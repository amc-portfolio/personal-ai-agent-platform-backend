<?php

namespace Tests\Unit\Ai;

use App\Ai\Tools\CalculatorTool;
use Tests\TestCase;

class CalculatorToolTest extends TestCase
{
    public function test_add_returns_sum(): void
    {
        $tool = new CalculatorTool;

        $result = $tool->execute(['operation' => 'add', 'a' => 2, 'b' => 3]);

        $this->assertSame('add', $result['operation']);
        $this->assertSame(2.0, $result['a']);
        $this->assertSame(3.0, $result['b']);
        $this->assertSame(5.0, $result['result']);
        $this->assertTrue($result['ok']);
    }

    public function test_subtract_returns_difference(): void
    {
        $tool = new CalculatorTool;

        $result = $tool->execute(['operation' => 'subtract', 'a' => 10, 'b' => 4]);

        $this->assertSame(6.0, $result['result']);
    }

    public function test_multiply_returns_product(): void
    {
        $tool = new CalculatorTool;

        $result = $tool->execute(['operation' => 'multiply', 'a' => 6, 'b' => 7]);

        $this->assertSame(42.0, $result['result']);
    }

    public function test_divide_returns_quotient(): void
    {
        $tool = new CalculatorTool;

        $result = $tool->execute(['operation' => 'divide', 'a' => 100, 'b' => 4]);

        $this->assertSame(25.0, $result['result']);
    }

    public function test_divide_by_zero_throws(): void
    {
        $tool = new CalculatorTool;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Division by zero is not allowed.');

        $tool->execute(['operation' => 'divide', 'a' => 10, 'b' => 0]);
    }

    public function test_invalid_operation_throws(): void
    {
        $tool = new CalculatorTool;

        $this->expectException(\RuntimeException::class);

        $tool->execute(['operation' => 'power', 'a' => 2, 'b' => 3]);
    }

    public function test_non_numeric_operand_throws(): void
    {
        $tool = new CalculatorTool;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Both operands must be numeric.');

        $tool->execute(['operation' => 'add', 'a' => 'x', 'b' => 3]);
    }

    public function test_definition_has_correct_shape(): void
    {
        $tool = new CalculatorTool;

        $def = $tool->definition();

        $this->assertSame('function', $def['type']);
        $this->assertSame('calculator', $def['function']['name']);
        $this->assertIsString($def['function']['description']);
        $this->assertArrayHasKey('parameters', $def['function']);
        $this->assertArrayHasKey('operation', $def['function']['parameters']['properties']);
        $this->assertArrayHasKey('a', $def['function']['parameters']['properties']);
        $this->assertArrayHasKey('b', $def['function']['parameters']['properties']);
    }

    public function test_permission_category_is_read(): void
    {
        $tool = new CalculatorTool;

        $this->assertSame('read', $tool->permissionCategory());
    }

    public function test_timeout_is_five_seconds(): void
    {
        $tool = new CalculatorTool;

        $this->assertSame(5, $tool->timeoutSeconds());
    }
}
