<?php

namespace App\Ai\Tools;

/**
 * Contract for a server-side AI tool.
 *
 * Every tool declares an OpenAI-compatible JSON schema, a permission
 * category, execution limits, and an `execute()` method. The server
 * re-validates every model-proposed call against the schema immediately
 * before execution. Tools never receive unbounded or user-controlled
 * shell/SQL/filesystem access.
 */
interface ToolInterface
{
    /**
     * Human-readable tool name (matches the name the model uses).
     */
    public function name(): string;

    /**
     * OpenAI-compatible tool definition for the model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array;

    /**
     * Permission category: read, modify, or destructive_external.
     */
    public function permissionCategory(): string;

    /**
     * Maximum execution time in seconds.
     */
    public function timeoutSeconds(): int;

    /**
     * Validate and execute the tool with the given arguments.
     *
     * @param  array<string, mixed>  $arguments  Arguments from the model (already schema-validated)
     * @return array<string, mixed> Safe result; never includes secrets or raw internals
     *
     * @throws \RuntimeException when execution fails
     */
    public function execute(array $arguments): array;
}
