<?php

namespace App\Pipeline\Nodes;

use App\Pipeline\Contracts\NodeHandler;
use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Operations\ArrayOperations;
use App\Pipeline\Operations\NumberOperations;
use App\Pipeline\Operations\StringOperations;

/**
 * Modifies one field on every document using a type-aware operation.
 *
 * Config:
 *   field:     the document field to transform (required)
 *   operation: one of the string/number/array operations (required)
 *   ...        operation-specific settings (value, search, replace, with, ...)
 */
class TransformNodeHandler implements NodeHandler
{
    public function __construct(
        private readonly StringOperations $strings,
        private readonly NumberOperations $numbers,
        private readonly ArrayOperations $arrays,
    ) {}

    public function handle(array $documents, array $config): array
    {
        $field = $config['field']
            ?? throw new NodeExecutionException('Transform node requires a [field] setting.');

        $operation = $config['operation']
            ?? throw new NodeExecutionException('Transform node requires an [operation] setting.');

        $applier = match (true) {
            in_array($operation, StringOperations::OPERATIONS, true) => $this->strings,
            in_array($operation, NumberOperations::OPERATIONS, true) => $this->numbers,
            in_array($operation, ArrayOperations::OPERATIONS, true) => $this->arrays,
            default => throw new NodeExecutionException("Unknown transform operation [{$operation}]."),
        };

        return array_map(function (array $document) use ($field, $operation, $config, $applier): array {
            if (! array_key_exists($field, $document)) {
                throw new NodeExecutionException("Document is missing field [{$field}].");
            }

            $document[$field] = $applier->apply($operation, $document[$field], $config);

            return $document;
        }, array_values($documents));
    }
}
