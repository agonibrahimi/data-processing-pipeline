<?php

namespace App\Pipeline\Operations;

use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Type-aware operations on string values.
 */
class StringOperations
{
    public const OPERATIONS = ['uppercase', 'lowercase', 'trim', 'replace'];

    /**
     * @param  array<string, mixed>  $config
     */
    public function apply(string $operation, mixed $value, array $config = []): string
    {
        if (! is_string($value)) {
            throw new NodeExecutionException(sprintf(
                'String operation [%s] expects a string value, got %s.',
                $operation, get_debug_type($value),
            ));
        }

        return match ($operation) {
            'uppercase' => mb_strtoupper($value),
            'lowercase' => mb_strtolower($value),
            'trim' => trim($value),
            'replace' => str_replace(
                (string) $this->required($config, 'search', $operation),
                (string) $this->required($config, 'replace', $operation),
                $value,
            ),
            default => throw new NodeExecutionException("Unknown string operation [{$operation}]."),
        };
    }

    private function required(array $config, string $key, string $operation): mixed
    {
        return $config[$key]
            ?? throw new NodeExecutionException("String operation [{$operation}] requires a [{$key}] setting.");
    }
}
