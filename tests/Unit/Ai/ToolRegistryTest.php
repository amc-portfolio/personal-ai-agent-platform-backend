<?php

namespace Tests\Unit\Ai;

use App\Ai\ToolRegistry;
use App\Ai\Tools\CalculatorTool;
use Tests\TestCase;

class ToolRegistryTest extends TestCase
{
    public function test_register_and_has(): void
    {
        $registry = new ToolRegistry;

        $this->assertFalse($registry->has('calculator'));

        $registry->register(new CalculatorTool);

        $this->assertTrue($registry->has('calculator'));
        $this->assertFalse($registry->has('nonexistent'));
    }

    public function test_get_returns_registered_tool(): void
    {
        $registry = new ToolRegistry;
        $registry->register(new CalculatorTool);

        $tool = $registry->get('calculator');

        $this->assertSame('calculator', $tool->name());
    }

    public function test_get_throws_for_unregistered_tool(): void
    {
        $registry = new ToolRegistry;

        $this->expectException(\InvalidArgumentException::class);

        $registry->get('nonexistent');
    }

    public function test_definitions_return_openai_format(): void
    {
        $registry = new ToolRegistry;
        $registry->register(new CalculatorTool);

        $definitions = $registry->definitions();

        $this->assertCount(1, $definitions);
        $this->assertSame('function', $definitions[0]['type']);
        $this->assertSame('calculator', $definitions[0]['function']['name']);
    }

    public function test_names_returns_all_tool_names(): void
    {
        $registry = new ToolRegistry;
        $registry->register(new CalculatorTool);

        $names = $registry->names();

        $this->assertSame(['calculator'], $names);
    }
}
