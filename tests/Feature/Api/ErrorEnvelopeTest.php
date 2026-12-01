<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorEnvelopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_errors_use_documented_envelope(): void
    {
        $response = $this->postJson('/api/v1/login', ['email' => 'not-an-email', 'password' => '']);

        $response->assertUnprocessable()
            ->assertJsonStructure(['error' => ['code', 'message', 'request_id', 'details']])
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.message', 'The given data was invalid.');

        $this->assertIsString($response->json('error.request_id'));
    }

    public function test_unauthenticated_uses_documented_envelope(): void
    {
        $response = $this->getJson('/api/v1/conversations');

        $response->assertUnauthorized()
            ->assertJsonStructure(['error' => ['code', 'message', 'request_id']])
            ->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_method_not_allowed_uses_documented_envelope(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/v1/me')
            ->assertMethodNotAllowed()
            ->assertJsonPath('error.code', 'method_not_allowed');
    }

    public function test_unknown_api_route_uses_not_found_envelope(): void
    {
        $this->getJson('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertJsonStructure(['error' => ['code', 'message', 'request_id']])
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_unexpected_errors_return_sanitized_internal_error_envelope(): void
    {
        Route::get('/api/v1/__boom', fn () => throw new \RuntimeException('secret internals'));

        $response = $this->getJson('/api/v1/__boom');

        $response->assertInternalServerError()
            ->assertJsonStructure(['error' => ['code', 'message', 'request_id']])
            ->assertJsonPath('error.code', 'internal_error')
            ->assertJsonPath('error.message', 'An unexpected error occurred.');

        $this->assertStringNotContainsString('secret internals', $response->getContent());
    }
}
