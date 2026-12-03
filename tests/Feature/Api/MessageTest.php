<?php

namespace Tests\Feature\Api;

use App\Ai\Agents\BasicAgent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock the agent so feature tests do not require a running model
        // server. AI provider behavior is covered by dedicated unit tests.
        $agent = \Mockery::mock(BasicAgent::class);
        $agent->shouldReceive('run')->andReturn([
            'content' => 'This is a mocked assistant response.',
            'tool_calls_used' => 0,
            'steps' => 1,
        ]);
        $this->app->instance(BasicAgent::class, $agent);
    }

    public function test_store_message_runs_agent_and_returns_assistant_response(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', [
                'content' => 'Hello, agent.',
            ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'message' => ['id', 'role', 'content', 'created_at'],
                    'assistant_message' => ['id', 'role', 'content', 'created_at'],
                    'task' => ['id', 'status', 'status_url'],
                    'agent' => ['tool_calls_used', 'steps'],
                ],
            ])
            ->assertJsonPath('data.message.role', 'user')
            ->assertJsonPath('data.message.content', 'Hello, agent.')
            ->assertJsonPath('data.assistant_message.role', 'assistant')
            ->assertJsonPath('data.assistant_message.content', 'This is a mocked assistant response.')
            ->assertJsonPath('data.task.status', 'completed');

        $this->assertSame(
            '/api/v1/tasks/'.$response->json('data.task.id'),
            $response->json('data.task.status_url')
        );
        $this->assertDatabaseHas('messages', [
            'id' => $response->json('data.message.id'),
            'conversation_id' => $conversation->id,
            'role' => 'user',
        ]);
        $this->assertDatabaseHas('messages', [
            'id' => $response->json('data.assistant_message.id'),
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $response->json('data.task.id'),
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'status' => 'completed',
            'summary' => 'This is a mocked assistant response.',
        ]);
    }

    public function test_store_message_truncates_task_summary(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);
        $longResponse = str_repeat('a', 300);

        // Override the mock to return a long assistant response for this test.
        $agent = \Mockery::mock(BasicAgent::class);
        $agent->shouldReceive('run')->andReturn([
            'content' => $longResponse,
            'tool_calls_used' => 0,
            'steps' => 1,
        ]);
        $this->app->instance(BasicAgent::class, $agent);

        $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', ['content' => 'Hi'])
            ->assertOk();

        $task = Task::first();
        $this->assertNotNull($task);
        $this->assertSame(281, mb_strlen($task->summary));
        $this->assertSame('…', mb_substr($task->summary, -1));
    }

    public function test_store_message_requires_content(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', []);

        $response->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['content']]]);
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_store_message_rejects_content_over_configured_max(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);
        $max = (int) config('app.message_max_chars');

        $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', [
                'content' => str_repeat('a', $max + 1),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed');

        $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', [
                'content' => str_repeat('a', $max),
            ])
            ->assertOk();
    }

    public function test_store_message_scopes_conversation_to_owner(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', ['content' => 'sneak'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');

        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_client_cannot_set_message_role(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', [
                'content' => 'hi',
                'role' => 'assistant',
            ])
            ->assertOk();

        $this->assertSame('user', $response->json('data.message.role'));
    }

    public function test_agent_unavailable_returns_graceful_error(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);

        // Override the mock to simulate an unavailable model server.
        $agent = \Mockery::mock(BasicAgent::class);
        $agent->shouldReceive('run')->andThrow(
            new \RuntimeException('The local model server is not available. Start llama-server and try again.')
        );
        $this->app->instance(BasicAgent::class, $agent);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', [
                'content' => 'Hello, agent.',
            ]);

        $response->assertStatus(503)
            ->assertJsonPath('error.code', 'agent_unavailable')
            ->assertJsonPath('error.details.task_status', 'failed');

        // The user message is still durable even when the agent fails.
        $this->assertDatabaseHas('messages', [
            'role' => 'user',
            'content' => 'Hello, agent.',
        ]);
        $this->assertDatabaseHas('tasks', [
            'status' => 'failed',
        ]);
    }
}
