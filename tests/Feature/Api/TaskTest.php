<?php

namespace Tests\Feature\Api;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_returns_safe_task_shape(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'summary' => 'Draft the report',
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/tasks/'.$task->id);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['id', 'status', 'summary', 'conversation_id', 'created_at', 'updated_at']])
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.summary', 'Draft the report');
    }

    public function test_show_scopes_task_to_owner(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->getJson('/api/v1/tasks/'.$task->id)
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_show_unknown_task_returns_not_found_envelope(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/tasks/'.fake()->uuid())
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
    }
}
