<?php

namespace App\Pipeline\Nodes;

use App\Pipeline\Contracts\NodeHandler;
use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Operations\Comparator;

/**
 * Removes documents that do not match a condition.
 *
 * Config:
 *   field:    the document field to test (required)
 *   operator: ==, !=, <, >, <=, >=, CONTAINS, STARTS_WITH, ENDS_WITH (required)
 *   value:    the value to compare against (required)
 */
class FilterNodeHandler implements NodeHandler
{
    public function __construct(
        private readonly Comparator $comparator,
    ) {}

    public function handle(array $documents, array $config): array
    {
        $field = $config['field']
            ?? throw new NodeExecutionException('Filter node requires a [field] setting.');

        $operator = $config['operator']
            ?? throw new NodeExecutionException('Filter node requires an [operator] setting.');

        if (! array_key_exists('value', $config)) {
            throw new NodeExecutionException('Filter node requires a [value] setting.');
        }

        return array_values(array_filter(
            $documents,
            function (array $document) use ($field, $operator, $config): bool {
                if (! array_key_exists($field, $document)) {
                    throw new NodeExecutionException("Document is missing field [{$field}].");
                }

                return $this->comparator->compare($document[$field], $operator, $config['value']);
            },
        ));
    }
}
