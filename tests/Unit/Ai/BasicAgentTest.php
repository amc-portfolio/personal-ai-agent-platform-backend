<?php

namespace Tests\Unit\Ai;

use App\Ai\Agents\BasicAgent;
use App\Ai\Providers\AiProviderInterface;
use App\Ai\ToolRegistry;
use App\Ai\Tools\CalculatorTool;
use Tests\TestCase;

class BasicAgentTest extends TestCase
{
    public function test_run_returns_provider_response_when_no_tool_calls(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('isAvailable')->willReturn(true);
        $provider->method('chat')->willReturn([
            'content' => 'The answer is 42.',
            'tool_calls' => [],
        ]);

        $registry = new ToolRegistry;
        $registry->register(new CalculatorTool);

        $agent = new BasicAgent($provider, $registry, maxSteps: 5);

        $result = $agent->run('What is 6 times 7?', []);

        $this->assertSame('The answer is 42.', $result['content']);
        $this->assertSame(0, $result['tool_calls_used']);
        $this->assertSame(1, $result['steps']);
    }

    public function test_run_executes_tool_call_and_feeds_result_back(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('isAvailable')->willReturn(true);

        // First call: model requests a calculator tool call.
        $provider->method('chat')->willReturnOnConsecutiveCalls(
            [
                'content' => null,
                'tool_calls' => [
                    [
                        'id' => 'call_1',
                        'name' => 'calculator',
                        'arguments' => ['operation' => 'add', 'a' => 2, 'b' => 3],
                    ],
                ],
            ],
            // Second call: model incorporates the tool result and answers.
            [
                'content' => '2 plus 3 equals 5.',
                'tool_calls' => [],
            ]
        );

        $registry = new ToolRegistry;
        $registry->register(new CalculatorTool);

        $agent = new BasicAgent($provider, $registry, maxSteps: 5);

        $result = $agent->run('What is 2 plus 3?', []);

        $this->assertSame('2 plus 3 equals 5.', $result['content']);
        $this->assertSame(1, $result['tool_calls_used']);
        $this->assertSame(2, $result['steps']);
    }

    public function test_run_throws_when_provider_unavailable(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('isAvailable')->willReturn(false);

        $registry = new ToolRegistry;
        $registry->register(new CalculatorTool);

        $agent = new BasicAgent($provider, $registry, maxSteps: 5);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('The local model server is not available');

        $agent->run('Hello', []);
    }

    public function test_run_hits_max_steps_without_final_response(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('isAvailable')->willReturn(true);

        // Every call requests a tool call, so the agent never gets a final answer.
        $provider->method('chat')->willReturn([
            'content' => null,
            'tool_calls' => [
                [
                    'id' => 'call_x',
                    'name' => 'calculator',
                    'arguments' => ['operation' => 'add', 'a' => 1, 'b' => 1],
                ],
            ],
        ]);

        $registry = new ToolRegistry;
        $registry->register(new CalculatorTool);

        $agent = new BasicAgent($provider, $registry, maxSteps: 2);

        $result = $agent->run('Keep calculating forever', []);

        $this->assertStringContainsString('unable to complete', $result['content']);
        $this->assertSame(2, $result['steps']);
    }

    public function test_run_handles_unregistered_tool_gracefully(): void
    {
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->method('isAvailable')->willReturn(true);

        // Model requests a tool that is not registered.
        $provider->method('chat')->willReturnOnConsecutiveCalls(
            [
                'content' => null,
                'tool_calls' => [
                    [
                        'id' => 'call_1',
                        'name' => 'nonexistent_tool',
                        'arguments' => [],
                    ],
                ],
            ],
            [
                'content' => 'I cannot use that tool.',
                'tool_calls' => [],
            ]
        );

        $registry = new ToolRegistry;
        $registry->register(new CalculatorTool);

        $agent = new BasicAgent($provider, $registry, maxSteps: 5);

        $result = $agent->run('Use the missing tool', []);

        $this->assertSame('I cannot use that tool.', $result['content']);
        $this->assertSame(0, $result['tool_calls_used']);
    }
}
