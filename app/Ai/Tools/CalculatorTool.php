<?php

namespace App\Ai\Tools;

use RuntimeException;

/**
 * Safe calculator tool.
 *
 * A read-only, side-effect-free tool for basic arithmetic. It demonstrates
 * the full tool-calling loop: the model decides to compute, the server
 * validates arguments, executes, and returns the result. No filesystem,
 * network, or shell access is involved.
 *
 * Supported operations: add, subtract, multiply, divide.
 */
class CalculatorTool implements ToolInterface
{
    public function name(): string
    {
        return 'calculator';
    }

    public function definition(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'calculator',
                'description' => 'Perform basic arithmetic: add, subtract, multiply, or divide two numbers.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'operation' => [
                            'type' => 'string',
                            'enum' => ['add', 'subtract', 'multiply', 'divide'],
                            'description' => 'The arithmetic operation to perform.',
                        ],
                        'a' => [
                            'type' => 'number',
                            'description' => 'First operand.',
                        ],
                        'b' => [
                            'type' => 'number',
                            'description' => 'Second operand.',
                        ],
                    ],
                    'required' => ['operation', 'a', 'b'],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    public function permissionCategory(): string
    {
        return 'read';
    }

    public function timeoutSeconds(): int
    {
        return 5;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    public function execute(array $arguments): array
    {
        $operation = $arguments['operation'] ?? null;
        $a = $arguments['a'] ?? null;
        $b = $arguments['b'] ?? null;

        if (! is_string($operation) || ! in_array($operation, ['add', 'subtract', 'multiply', 'divide'], true)) {
            throw new RuntimeException('Invalid operation. Must be add, subtract, multiply, or divide.');
        }

        if (! is_numeric($a) || ! is_numeric($b)) {
            throw new RuntimeException('Both operands must be numeric.');
        }

        $a = (float) $a;
        $b = (float) $b;

        try {
            $result = match ($operation) {
                'add' => $a + $b,
                'subtract' => $a - $b,
                'multiply' => $a * $b,
                'divide' => $b === 0.0
                    ? throw new RuntimeException('Division by zero is not allowed.')
                    : $a / $b,
            };

            if (! is_finite($result)) {
                throw new RuntimeException('Result is not a finite number.');
            }

            return [
                'ok' => true,
                'operation' => $operation,
                'a' => $a,
                'b' => $b,
                'result' => $result,
            ];
        } catch (\Throwable $e) {
            if ($e instanceof RuntimeException) {
                throw $e;
            }

            throw new RuntimeException('Calculation failed: '.$e->getMessage(), 0, $e);
        }
    }
}
