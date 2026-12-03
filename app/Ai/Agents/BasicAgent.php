<?php

namespace App\Ai\Agents;

use App\Ai\Providers\AiProviderInterface;
use App\Ai\ToolRegistry;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Basic general-purpose agent.
 *
 * Runs a bounded model/tool loop:
 *   1. Build conversation context from persisted history plus a system prompt.
 *   2. Ask the model for a response (with registered tools available).
 *   3. For each tool call the model proposes, validate it against the
 *      server-owned registry and execute it.
 *   4. Feed tool results back to the model and repeat until the model
 *      produces a final text response or the step limit is reached.
 *
 * Hidden chain-of-thought is never exposed; only concise tool activity and
 * the final response are returned.
 */
class BasicAgent
{
    /**
     * System instruction that defines the agent's behavior and tool policy.
     *
     * @var string
     */
    protected const SYSTEM_PROMPT = <<<'PROMPT'
You are a helpful local AI assistant running on the user's own machine.
You have access to a small set of safe tools. Use them when the user's
request requires computation, lookup, or action that a tool can perform.

Rules:
- Only call tools that are listed in the available tools. Never invent tools.
- Before acting, briefly explain what you are doing in plain language.
- If a tool fails, report the error honestly and do not retry blindly.
- Do not expose your internal reasoning. Provide concise summaries of tool
  activity and your final answer.
- When you have enough information to answer, produce the final response
  without calling more tools.
PROMPT;

    protected AiProviderInterface $provider;

    protected ToolRegistry $registry;

    protected int $maxSteps;

    public function __construct(AiProviderInterface $provider, ToolRegistry $registry, int $maxSteps = 10)
    {
        $this->provider = $provider;
        $this->registry = $registry;
        $this->maxSteps = $maxSteps;
    }

    /**
     * Run the agent on a user message and return the assistant's response.
     *
     * @param  array<array<string, mixed>>  $history  Prior messages as { role, content }
     * @return array{content: string, tool_calls_used: int, steps: int}
     *
     * @throws RuntimeException when the provider is unavailable or execution fails
     */
    public function run(string $userMessage, array $history = []): array
    {
        if (! $this->provider->isAvailable()) {
            throw new RuntimeException(
                'The local model server is not available. Start llama-server and try again.'
            );
        }

        $messages = $this->buildMessages($userMessage, $history);
        $tools = $this->registry->definitions();

        $toolCallsUsed = 0;
        $steps = 0;

        for ($step = 0; $step < $this->maxSteps; $step++) {
            $steps = $step + 1;

            $result = $this->provider->chat($messages, $tools);

            // No tool calls: the model has produced a final response.
            if (empty($result['tool_calls'])) {
                $content = $result['content'] ?? '';

                return [
                    'content' => trim((string) $content),
                    'tool_calls_used' => $toolCallsUsed,
                    'steps' => $steps,
                ];
            }

            // Execute each tool call the model requested.
            foreach ($result['tool_calls'] as $toolCall) {
                $toolName = $toolCall['name'] ?? '';
                $arguments = $toolCall['arguments'] ?? [];

                if (! $this->registry->has($toolName)) {
                    Log::warning('Model requested unregistered tool', [
                        'tool' => $toolName,
                    ]);

                    $messages[] = [
                        'role' => 'tool',
                        'content' => json_encode([
                            'error' => 'Tool "'.$toolName.'" is not available.',
                        ], JSON_UNESCAPED_SLASHES),
                    ];

                    continue;
                }

                $tool = $this->registry->get($toolName);

                try {
                    $toolResult = $tool->execute($arguments);
                    $toolCallsUsed++;

                    $messages[] = [
                        'role' => 'tool',
                        'content' => json_encode($toolResult, JSON_UNESCAPED_SLASHES),
                    ];

                    Log::info('Agent tool executed', [
                        'tool' => $toolName,
                        'category' => $tool->permissionCategory(),
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Agent tool execution failed', [
                        'tool' => $toolName,
                        'error' => $e->getMessage(),
                    ]);

                    $messages[] = [
                        'role' => 'tool',
                        'content' => json_encode([
                            'error' => $e->getMessage(),
                        ], JSON_UNESCAPED_SLASHES),
                    ];
                }
            }

            // Continue the loop to let the model incorporate tool results.
        }

        // Max steps reached without a final response.
        return [
            'content' => 'I was unable to complete your request within the allowed number of steps. Please try again with a simpler request.',
            'tool_calls_used' => $toolCallsUsed,
            'steps' => $steps,
        ];
    }

    /**
     * Build the message array for the provider, including system prompt.
     *
     * @param  array<array<string, mixed>>  $history
     * @return array<array<string, mixed>>
     */
    protected function buildMessages(string $userMessage, array $history): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => self::SYSTEM_PROMPT,
            ],
        ];

        foreach ($history as $message) {
            $role = $message['role'] ?? 'user';
            $content = $message['content'] ?? '';

            if ($role === 'system') {
                continue; // system prompt is set once at the top
            }

            $messages[] = [
                'role' => $role,
                'content' => (string) $content,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $userMessage,
        ];

        return $messages;
    }
}
