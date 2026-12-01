<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_valid_credentials_establishes_session(): void
    {
        $user = User::factory()->create(['email' => 'local@localhost']);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'local@localhost',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['authenticated', 'user' => ['id', 'name', 'email', 'created_at']]])
            ->assertJsonPath('data.authenticated', true)
            ->assertJsonPath('data.user.email', 'local@localhost');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_with_wrong_password_returns_validation_envelope(): void
    {
        User::factory()->create(['email' => 'local@localhost']);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'local@localhost',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonStructure(['error' => ['code', 'message', 'request_id', 'details' => ['email']]])
            ->assertJsonPath('error.code', 'validation_failed');

        $this->assertGuest();
    }

    public function test_login_with_missing_fields_returns_validation_envelope(): void
    {
        $response = $this->postJson('/api/v1/login', []);

        $response->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['email', 'password']]]);
    }

    public function test_me_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_me_returns_safe_profile_without_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/v1/me');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);

        $this->assertArrayNotHasKey('password', $response->json('data'));
        $this->assertArrayNotHasKey('remember_token', $response->json('data'));
    }

    public function test_logout_invalidates_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/logout');

        $response->assertOk()->assertJsonPath('data.authenticated', false);

        // The route is guarded by `auth:sanctum`, so the Authenticate middleware makes
        // `sanctum` the default guard for the request. That guard is a stateless
        // per-request resolver whose in-memory user is only cached within a single
        // test process — it is not the session state. The web/session guard is the
        // source of truth for "was the session invalidated", so assert against it.
        $this->assertGuest('web');
    }
}
