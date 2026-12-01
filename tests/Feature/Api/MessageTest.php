<?php

namespace Tests\Feature\Api;

use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_message_returns_202_with_message_and_pending_task(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', [
                'content' => 'Hello, agent.',
            ]);

        $response->assertStatus(202)
            ->assertJsonStructure([
                'data' => [
                    'message' => ['id', 'role', 'content', 'created_at'],
                    'task' => ['id', 'status', 'status_url'],
                ],
            ])
            ->assertJsonPath('data.message.role', 'user')
            ->assertJsonPath('data.message.content', 'Hello, agent.')
            ->assertJsonPath('data.task.status', 'pending');

        $this->assertSame(
            '/api/v1/tasks/'.$response->json('data.task.id'),
            $response->json('data.task.status_url')
        );
        $this->assertDatabaseHas('messages', [
            'id' => $response->json('data.message.id'),
            'conversation_id' => $conversation->id,
            'role' => 'user',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $response->json('data.task.id'),
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'status' => 'pending',
            'summary' => 'Hello, agent.',
        ]);
    }

    public function test_store_message_truncates_task_summary(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id]);
        $content = str_repeat('a', 300);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/conversations/'.$conversation->id.'/messages', ['content' => $content])
            ->assertStatus(202);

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
            ->assertStatus(202);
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
            ->assertStatus(202);

        $this->assertSame('user', $response->json('data.message.role'));
    }
}
