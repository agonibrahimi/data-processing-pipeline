<?php

namespace App\Pipeline\Nodes;

use App\Pipeline\Contracts\NodeHandler;
use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Orders documents by a field.
 *
 * Config:
 *   field:     the document field to sort by (required)
 *   direction: "asc" (default) | "desc"
 */
class SortNodeHandler implements NodeHandler
{
    public function handle(array $documents, array $config): array
    {
        $field = $config['field']
            ?? throw new NodeExecutionException('Sort node requires a [field] setting.');

        $direction = $config['direction'] ?? 'asc';

        if (! in_array($direction, ['asc', 'desc'], true)) {
            throw new NodeExecutionException("Sort direction must be [asc] or [desc], got [{$direction}].");
        }

        $documents = array_values($documents);

        usort($documents, function (array $a, array $b) use ($field): int {
            return $this->comparable($a, $field) <=> $this->comparable($b, $field);
        });

        return $direction === 'desc' ? array_reverse($documents) : $documents;
    }

    private function comparable(array $document, string $field): mixed
    {
        if (! array_key_exists($field, $document)) {
            throw new NodeExecutionException("Document is missing field [{$field}].");
        }

        $value = $document[$field];

        if (is_array($value)) {
            throw new NodeExecutionException("Cannot sort by field [{$field}]: value is an array.");
        }

        return $value;
    }
}
