<?php

namespace App\Ai\Providers;

/**
 * Contract for an AI chat provider.
 *
 * Implementations must target an OpenAI-compatible chat/completions endpoint
 * and support optional tool calling. The provider is the only place that
 * knows the model server's wire format; the rest of the application deals
 * in domain-level messages and tool results.
 */
interface AiProviderInterface
{
    /**
     * Get a human-readable provider name (for logs and diagnostics).
     */
    public function name(): string;

    /**
     * Check whether the model server is reachable and responsive.
     */
    public function isAvailable(): bool;

    /**
     * Send a chat completion request and return the assistant's response.
     *
     * @param  array<string, mixed>  $messages  Array of { role, content } entries
     * @param  array<string, mixed>  $tools  Optional tool definitions (OpenAI format)
     * @param  array<string, mixed>  $options  Additional call options
     * @return array{content: string|null, tool_calls: list<array{id: string, name: string, arguments: array<string, mixed>}>}
     *
     * @throws \RuntimeException when the provider is unavailable or the request fails
     */
    public function chat(array $messages, array $tools = [], array $options = []): array;
}
