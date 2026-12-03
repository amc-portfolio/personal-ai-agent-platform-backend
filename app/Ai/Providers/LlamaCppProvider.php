<?php

namespace App\Ai\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * llama.cpp `llama-server` provider backed by its OpenAI-compatible API.
 *
 * Connection details (base URL, model, timeouts) come from configuration
 * only; nothing is hardcoded. The server must be started separately (by the
 * user or a process manager) with the `--jinja` option for tool-calling
 * support. This provider never starts or manages the server process.
 */
class LlamaCppProvider implements AiProviderInterface
{
    /**
     * @var array<string, mixed>
     */
    protected array $config;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function name(): string
    {
        return 'llama-cpp';
    }

    public function isAvailable(): bool
    {
        try {
            $response = Http::withOptions([
                'verify' => false,
            ])
                ->withToken($this->config['api_key'] ?? '')
                ->timeout((int) ($this->config['connect_timeout'] ?? 10))
                ->get(rtrim((string) $this->config['base_url'] ?? '', '/').'/v1/models');

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('llama.cpp provider unavailable', [
                'provider' => $this->name(),
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $messages
     * @param  array<string, mixed>  $tools
     * @param  array<string, mixed>  $options
     * @return array{content: string|null, tool_calls: list<array{id: string, name: string, arguments: array<string, mixed>}>}
     *
     * @throws RuntimeException
     */
    public function chat(array $messages, array $tools = [], array $options = []): array
    {
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? ''), '/');
        $model = $this->config['model'] ?? null;

        if (! $model) {
            throw new RuntimeException('llama.cpp model is not configured.');
        }

        $payload = [
            'model' => $model,
            'messages' => $this->normalizeMessages($messages),
            'temperature' => (float) ($this->config['temperature'] ?? 0.7),
            'top_p' => (float) ($this->config['top_p'] ?? 0.95),
            'max_tokens' => (int) ($this->config['max_tokens'] ?? 1024),
            'stream' => (bool) ($this->config['stream'] ?? true),
        ];

        if ($tools) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        // Merge caller-supplied options (e.g. per-request temperature override).
        foreach ($options as $key => $value) {
            $payload[$key] = $value;
        }

        try {
            $response = Http::withOptions([
                'verify' => false,
            ])
                ->withToken($this->config['api_key'] ?? '')
                ->timeout((int) ($this->config['timeout'] ?? 120))
                ->withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->post("{$baseUrl}/v1/chat/completions", $payload);

            if (! $response->successful()) {
                Log::error('llama.cpp chat request failed', [
                    'provider' => $this->name(),
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new RuntimeException(
                    'Model server returned HTTP '.$response->status().'. Is llama-server running?',
                );
            }

            $data = $response->json();

            if (! isset($data['choices'][0]['message'])) {
                throw new RuntimeException('Unexpected response from model server: no message in choices.');
            }

            $message = $data['choices'][0]['message'];

            return [
                'content' => $message['content'] ?? null,
                'tool_calls' => $this->normalizeToolCalls($message['tool_calls'] ?? []),
            ];
        } catch (\Throwable $e) {
            if ($e instanceof RuntimeException) {
                throw $e;
            }

            Log::error('llama.cpp chat request exception', [
                'provider' => $this->name(),
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('Unable to reach the model server: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Normalize message roles/content into the provider's expected shape.
     *
     * @param  array<string, mixed>  $messages
     * @return array<array<string, mixed>>
     */
    protected function normalizeMessages(array $messages): array
    {
        $normalized = [];

        foreach ($messages as $message) {
            $role = $message['role'] ?? 'user';
            $content = $message['content'] ?? '';

            // Skip assistant messages that only carry tool-call results; the
            // local model handles them through the tool_calls round-trip.
            $normalized[] = [
                'role' => $role,
                'content' => $content,
            ];
        }

        return $normalized;
    }

    /**
     * Normalize raw tool_calls from the provider into a uniform shape.
     *
     * @param  array<string, mixed>  $toolCalls
     * @return array<array{id: string, name: string, arguments: array<string, mixed>}>
     */
    protected function normalizeToolCalls(array $toolCalls): array
    {
        $normalized = [];

        foreach ($toolCalls as $call) {
            $function = $call['function'] ?? null;
            if (! $function) {
                continue;
            }

            $arguments = [];
            $rawArguments = $function['arguments'] ?? '{}';

            if (is_string($rawArguments)) {
                $decoded = json_decode($rawArguments, true);
                $arguments = is_array($decoded) ? $decoded : [];
            } elseif (is_array($rawArguments)) {
                $arguments = $rawArguments;
            }

            $normalized[] = [
                'id' => $call['id'] ?? uniqid('call_', true),
                'name' => $function['name'] ?? '',
                'arguments' => $arguments,
            ];
        }

        return $normalized;
    }
}
