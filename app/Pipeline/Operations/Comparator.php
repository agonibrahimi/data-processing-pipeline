<?php

namespace App\Pipeline\Operations;

use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Evaluates a comparison between two values.
 *
 * Shared by the filter node and the array "filter" operation.
 */
class Comparator
{
    public const OPERATORS = [
        '==', '!=', '<', '>', '<=', '>=',
        'CONTAINS', 'STARTS_WITH', 'ENDS_WITH',
    ];

    public function compare(mixed $left, string $operator, mixed $right): bool
    {
        return match ($operator) {
            '==' => $left == $right,
            '!=' => $left != $right,
            '<' => $left < $right,
            '>' => $left > $right,
            '<=' => $left <= $right,
            '>=' => $left >= $right,
            'CONTAINS' => $this->stringPair($left, $right, $operator, str_contains(...)),
            'STARTS_WITH' => $this->stringPair($left, $right, $operator, str_starts_with(...)),
            'ENDS_WITH' => $this->stringPair($left, $right, $operator, str_ends_with(...)),
            default => throw new NodeExecutionException("Unknown comparison operator [{$operator}]."),
        };
    }

    /**
     * @param  callable(string, string): bool  $callback
     */
    private function stringPair(mixed $left, mixed $right, string $operator, callable $callback): bool
    {
        if (! is_string($left) || ! is_string($right)) {
            throw new NodeExecutionException(
                "Operator [{$operator}] expects string values on both sides.",
            );
        }

        return $callback($left, $right);
    }
}
