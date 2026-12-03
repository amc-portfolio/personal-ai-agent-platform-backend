<?php

namespace App\Ai;

use App\Ai\Tools\ToolInterface;
use InvalidArgumentException;

/**
 * Server-owned tool registry.
 *
 * Tools are registered explicitly by the application; the model can only
 * call tools that appear here. Each tool declares its own schema, permission
 * category, limits, and audit behavior.
 */
class ToolRegistry
{
    /**
     * @var array<string, ToolInterface>
     */
    protected array $tools = [];

    /**
     * Register a tool instance.
     *
     * @return $this
     */
    public function register(ToolInterface $tool): self
    {
        $this->tools[$tool->name()] = $tool;

        return $this;
    }

    /**
     * Check whether a tool is registered.
     */
    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    /**
     * Get a registered tool by name.
     *
     * @throws InvalidArgumentException when the tool is not registered
     */
    public function get(string $name): ToolInterface
    {
        if (! $this->has($name)) {
            throw new InvalidArgumentException('Tool "'.$name.'" is not registered.');
        }

        return $this->tools[$name];
    }

    /**
     * Get all registered tool definitions in OpenAI format.
     *
     * @return array<array<string, mixed>>
     */
    public function definitions(): array
    {
        $definitions = [];

        foreach ($this->tools as $tool) {
            $definitions[] = $tool->definition();
        }

        return $definitions;
    }

    /**
     * Get all registered tool names.
     *
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_keys($this->tools);
    }
}
