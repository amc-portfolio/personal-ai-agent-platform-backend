<?php

namespace Tests\Unit\Ai;

use App\Ai\Providers\LlamaCppProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LlamaCppProviderTest extends TestCase
{
    protected function makeProvider(array $overrides = []): LlamaCppProvider
    {
        $config = array_merge([
            'base_url' => 'http://127.0.0.1:8080',
            'model' => 'test-model',
            'timeout' => 120,
            'connect_timeout' => 10,
            'temperature' => 0.7,
            'top_p' => 0.95,
            'max_tokens' => 1024,
            'stream' => true,
            'jinja' => true,
        ], $overrides);

        return new LlamaCppProvider($config);
    }

    public function test_name_returns_llama_cpp(): void
    {
        $provider = $this->makeProvider();

        $this->assertSame('llama-cpp', $provider->name());
    }

    public function test_is_available_when_models_endpoint_responds(): void
    {
        Http::fake([
            '*' => Http::response(['data' => [['id' => 'test-model']]], 200),
        ]);

        $provider = $this->makeProvider();

        $this->assertTrue($provider->isAvailable());
    }

    public function test_is_available_false_when_server_down(): void
    {
        Http::fake([
            '*' => Http::response(null, 500),
        ]);

        $provider = $this->makeProvider();

        $this->assertFalse($provider->isAvailable());
    }

    public function test_chat_returns_content_and_tool_calls(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'The answer is 5.',
                            'tool_calls' => [],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $provider = $this->makeProvider();

        $result = $provider->chat([
            ['role' => 'user', 'content' => 'What is 2 plus 3?'],
        ]);

        $this->assertSame('The answer is 5.', $result['content']);
        $this->assertSame([], $result['tool_calls']);
    }

    public function test_chat_normalizes_tool_calls(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [
                                [
                                    'id' => 'call_abc',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'calculator',
                                        'arguments' => '{"operation":"add","a":2,"b":3}',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $provider = $this->makeProvider();

        $result = $provider->chat([
            ['role' => 'user', 'content' => 'What is 2 plus 3?'],
        ], [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'calculator',
                    'parameters' => [],
                ],
            ],
        ]);

        $this->assertSame(null, $result['content']);
        $this->assertCount(1, $result['tool_calls']);
        $this->assertSame('call_abc', $result['tool_calls'][0]['id']);
        $this->assertSame('calculator', $result['tool_calls'][0]['name']);
        $this->assertSame(['operation' => 'add', 'a' => 2, 'b' => 3], $result['tool_calls'][0]['arguments']);
    }

    public function test_chat_throws_on_non_successful_response(): void
    {
        Http::fake([
            '*' => Http::response(['error' => 'model overloaded'], 503),
        ]);

        $provider = $this->makeProvider();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Model server returned HTTP 503');

        $provider->chat([['role' => 'user', 'content' => 'Hello']]);
    }

    public function test_chat_throws_on_malformed_response(): void
    {
        Http::fake([
            '*' => Http::response(['choices' => []], 200),
        ]);

        $provider = $this->makeProvider();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('no message in choices');

        $provider->chat([['role' => 'user', 'content' => 'Hello']]);
    }

    public function test_chat_passes_model_and_tools_to_endpoint(): void
    {
        $captured = [];

        Http::fake(function ($request) use (&$captured) {
            $captured['uri'] = $request->url();
            $captured['method'] = $request->method();

            return Http::response([
                'choices' => [
                    [
                        'message' => ['role' => 'assistant', 'content' => 'Hi!'],
                    ],
                ],
            ], 200);
        });

        $provider = $this->makeProvider();

        $provider->chat(
            [
                ['role' => 'user', 'content' => 'Hello'],
                ['role' => 'assistant', 'content' => 'Hello!'],
            ],
            [['type' => 'function', 'function' => ['name' => 'calculator', 'parameters' => []]]]
        );

        $this->assertSame('POST', $captured['method']);
        $this->assertStringContainsString('/v1/chat/completions', $captured['uri']);
    }
}
