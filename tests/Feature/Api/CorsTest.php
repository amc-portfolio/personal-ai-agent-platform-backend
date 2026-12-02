<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CORS contract for the stateful-SPA frontend origin (docs/API_CONTRACTS.md).
 *
 * The browser sends credentialed (cookie) requests from the Vite origin, so
 * the server must echo the exact allowed origin with
 * Access-Control-Allow-Credentials: true. A wildcard origin can never be
 * credentialed, and untrusted origins must never be granted access.
 *
 * Note: with exactly one allowed origin, fruitcake/laravel-cors emits a
 * constant Access-Control-Allow-Origin header on every CORS-path response
 * (safe for caching because the value never varies). Browsers reject the
 * response for any requester that does not match, so the security property
 * to assert is that the header never echoes an untrusted origin and is
 * never a wildcard — not that the header is absent.
 */
class CorsTest extends TestCase
{
    use RefreshDatabase;

    private const VITE_ORIGIN = 'http://127.0.0.1:5173';

    public function test_preflight_from_allowed_origin_is_credentialed_and_echoed(): void
    {
        $response = $this->call('OPTIONS', '/api/v1/login', server: [
            'HTTP_ORIGIN' => self::VITE_ORIGIN,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type, x-xsrf-token',
        ]);

        $response->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', self::VITE_ORIGIN)
            ->assertHeader('Access-Control-Allow-Credentials', 'true')
            ->assertHeader('Access-Control-Allow-Methods')
            ->assertHeader('Access-Control-Allow-Headers');
    }

    public function test_preflight_from_untrusted_origin_is_never_granted(): void
    {
        $response = $this->call('OPTIONS', '/api/v1/login', server: [
            'HTTP_ORIGIN' => 'https://evil.example.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);

        $response->assertNoContent();

        // A constant single-origin header may be present (see class note),
        // but it must never grant the requesting untrusted origin.
        $headers = $response->headers->all();
        $allowOrigin = $headers['access-control-allow-origin'][0] ?? null;
        $this->assertNotSame('https://evil.example.com', $allowOrigin);
        $this->assertNotSame('*', $allowOrigin);
    }

    public function test_actual_cross_origin_response_includes_credentials_headers(): void
    {
        $response = $this->withHeaders(['Origin' => self::VITE_ORIGIN])
            ->postJson('/api/v1/login', [
                'email' => 'missing-user@example.com',
                'password' => 'whatever',
            ]);

        // The request itself fails validation, but the CORS headers must be
        // present on every cross-origin response, including errors.
        $response->assertUnprocessable()
            ->assertHeader('Access-Control-Allow-Origin', self::VITE_ORIGIN)
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_csrf_bootstrap_is_cors_covered(): void
    {
        $response = $this->call('GET', '/sanctum/csrf-cookie', server: [
            'HTTP_ORIGIN' => self::VITE_ORIGIN,
        ]);

        $response->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', self::VITE_ORIGIN)
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }
}
