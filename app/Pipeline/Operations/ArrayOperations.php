<?php

namespace App\Pipeline\Operations;

use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Type-aware operations on array values.
 */
class ArrayOperations
{
    public const OPERATIONS = ['sort', 'unique', 'length', 'map', 'filter'];

    public function __construct(
        private readonly StringOperations $strings,
        private readonly NumberOperations $numbers,
        private readonly Comparator $comparator,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public function apply(string $operation, mixed $value, array $config = []): mixed
    {
        if (! is_array($value)) {
            throw new NodeExecutionException(sprintf(
                'Array operation [%s] expects an array value, got %s.',
                $operation, get_debug_type($value),
            ));
        }

        return match ($operation) {
            'sort' => $this->sort($value, ($config['direction'] ?? 'asc') === 'desc'),
            'unique' => array_values(array_unique($value, SORT_REGULAR)),
            'length' => count($value),
            'map' => $this->map($value, $config),
            'filter' => $this->filter($value, $config),
            default => throw new NodeExecutionException("Unknown array operation [{$operation}]."),
        };
    }

    /**
     * @param  array<int, mixed>  $value
     * @return array<int, mixed>
     */
    private function sort(array $value, bool $descending): array
    {
        $descending ? rsort($value) : sort($value);

        return $value;
    }

    /**
     * Apply a string or number operation to every element.
     *
     * Config: ['with' => ['operation' => 'uppercase', ...operation settings]]
     *
     * @param  array<int, mixed>  $value
     * @return array<int, mixed>
     */
    private function map(array $value, array $config): array
    {
        $with = $config['with'] ?? throw new NodeExecutionException(
            'Array operation [map] requires a [with] setting describing the element operation.',
        );

        $operation = $with['operation'] ?? throw new NodeExecutionException(
            'Array operation [map] requires [with.operation].',
        );

        $applier = match (true) {
            in_array($operation, StringOperations::OPERATIONS, true) => $this->strings,
            in_array($operation, NumberOperations::OPERATIONS, true) => $this->numbers,
            default => throw new NodeExecutionException("Unknown map element operation [{$operation}]."),
        };

        return array_map(
            fn (mixed $element): mixed => $applier->apply($operation, $element, $with),
            array_values($value),
        );
    }

    /**
     * Keep elements matching a comparison.
     *
     * Config: ['with' => ['operator' => '>=', 'value' => 18]]
     *
     * @param  array<int, mixed>  $value
     * @return array<int, mixed>
     */
    private function filter(array $value, array $config): array
    {
        $with = $config['with'] ?? throw new NodeExecutionException(
            'Array operation [filter] requires a [with] setting describing the condition.',
        );

        $operator = $with['operator'] ?? throw new NodeExecutionException(
            'Array operation [filter] requires [with.operator].',
        );

        if (! array_key_exists('value', $with)) {
            throw new NodeExecutionException('Array operation [filter] requires [with.value].');
        }

        return array_values(array_filter(
            $value,
            fn (mixed $element): bool => $this->comparator->compare($element, $operator, $with['value']),
        ));
    }
}
