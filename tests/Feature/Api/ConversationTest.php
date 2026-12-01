<?php

namespace Tests\Feature\Api;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/v1/conversations')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_index_returns_only_own_conversations_with_meta(): void
    {
        $user = User::factory()->create();
        Conversation::factory()->count(2)->create(['user_id' => $user->id]);
        Conversation::factory()->create(); // another user's conversation

        $response = $this->actingAs($user)->getJson('/api/v1/conversations');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total', 'last_page']])
            ->assertJsonPath('meta.total', 2);
    }

    public function test_store_creates_conversation_with_or_without_title(): void
    {
        $user = User::factory()->create();

        $blank = $this->actingAs($user)->postJson('/api/v1/conversations');
        $blank->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'title', 'created_at', 'updated_at']])
            ->assertJsonPath('data.title', null);
        $this->assertDatabaseHas('conversations', ['id' => $blank->json('data.id'), 'user_id' => $user->id]);

        $titled = $this->actingAs($user)->postJson('/api/v1/conversations', ['title' => 'Notes']);
        $titled->assertCreated()->assertJsonPath('data.title', 'Notes');
    }

    public function test_show_returns_metadata_and_paginated_messages(): void
    {
        $user = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $user->id, 'title' => 'Chat']);
        Message::factory()->create(['conversation_id' => $conversation->id, 'content' => 'first']);
        Message::factory()->create(['conversation_id' => $conversation->id, 'content' => 'second']);

        $response = $this->actingAs($user)->getJson('/api/v1/conversations/'.$conversation->id);

        $response->assertOk()
            ->assertJsonPath('data.conversation.id', $conversation->id)
            ->assertJsonPath('data.conversation.title', 'Chat')
            ->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.0.content', 'first')
            ->assertJsonPath('data.messages.1.content', 'second')
            ->assertJsonStructure(['meta' => ['current_page', 'per_page', 'total', 'last_page']])
            ->assertJsonPath('meta.total', 2);
    }

    public function test_show_scopes_conversation_to_owner(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($intruder)->getJson('/api/v1/conversations/'.$conversation->id);

        $response->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_update_changes_title_only_for_owner(): void
    {
        $owner = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->patchJson('/api/v1/conversations/'.$conversation->id, ['title' => 'Renamed'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Renamed');
        $this->assertDatabaseHas('conversations', ['id' => $conversation->id, 'title' => 'Renamed']);

        $intruder = User::factory()->create();
        $this->actingAs($intruder)
            ->patchJson('/api/v1/conversations/'.$conversation->id, ['title' => 'Hijack'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
        $this->assertDatabaseHas('conversations', ['id' => $conversation->id, 'title' => 'Renamed']);
    }

    public function test_destroy_soft_deletes_only_own_conversation(): void
    {
        $owner = User::factory()->create();
        $conversation = Conversation::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->deleteJson('/api/v1/conversations/'.$conversation->id)
            ->assertOk()
            ->assertJsonPath('data.deleted', true);
        $this->assertSoftDeleted('conversations', ['id' => $conversation->id]);

        $intruder = User::factory()->create();
        $other = Conversation::factory()->create(['user_id' => $owner->id]);
        $this->actingAs($intruder)
            ->deleteJson('/api/v1/conversations/'.$other->id)
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
        $this->assertDatabaseHas('conversations', ['id' => $other->id]);
    }
}
