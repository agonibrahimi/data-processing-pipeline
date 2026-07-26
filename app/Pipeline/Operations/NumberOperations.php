<?php

namespace App\Pipeline\Operations;

use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Type-aware operations on numeric values.
 */
class NumberOperations
{
    public const OPERATIONS = ['increment', 'add', 'subtract', 'multiply', 'divide', 'round', 'pow'];

    /**
     * @param  array<string, mixed>  $config
     */
    public function apply(string $operation, mixed $value, array $config = []): int|float
    {
        if (! is_int($value) && ! is_float($value)) {
            throw new NodeExecutionException(sprintf(
                'Number operation [%s] expects a numeric value, got %s.',
                $operation, get_debug_type($value),
            ));
        }

        return match ($operation) {
            'increment' => $value + 1,
            'add' => $value + $this->operand($config, $operation),
            'subtract' => $value - $this->operand($config, $operation),
            'multiply' => $value * $this->operand($config, $operation),
            'divide' => $this->divide($value, $this->operand($config, $operation)),
            'round' => round($value, (int) ($config['precision'] ?? 0)),
            'pow' => $value ** $this->operand($config, $operation, 'exponent'),
            default => throw new NodeExecutionException("Unknown number operation [{$operation}]."),
        };
    }

    private function operand(array $config, string $operation, string $key = 'value'): int|float
    {
        $operand = $config[$key]
            ?? throw new NodeExecutionException("Number operation [{$operation}] requires a [{$key}] setting.");

        if (! is_int($operand) && ! is_float($operand)) {
            throw new NodeExecutionException("Number operation [{$operation}] requires a numeric [{$key}] setting.");
        }

        return $operand;
    }

    private function divide(int|float $value, int|float $divisor): int|float
    {
        if ($divisor == 0) {
            throw new NodeExecutionException('Division by zero.');
        }

        return $value / $divisor;
    }
}
