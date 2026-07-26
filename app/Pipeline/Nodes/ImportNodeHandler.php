<?php

namespace App\Pipeline\Nodes;

use App\Pipeline\Contracts\DataSource;
use App\Pipeline\Contracts\NodeHandler;
use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Loads initial data from an external source, replacing the current documents.
 *
 * Config:
 *   source: "file" | "database" | "http_api" (required)
 *   ...     source-specific settings (path, table, url, ...)
 */
class ImportNodeHandler implements NodeHandler
{
    /**
     * @param  array<string, DataSource>  $sources  keyed by source name
     */
    public function __construct(
        private readonly array $sources,
    ) {}

    public function handle(array $documents, array $config): array
    {
        $source = $config['source']
            ?? throw new NodeExecutionException('Import node requires a [source] setting.');

        $reader = $this->sources[$source]
            ?? throw new NodeExecutionException(sprintf(
                'Unknown import source [%s]. Available: %s.',
                $source, implode(', ', array_keys($this->sources)),
            ));

        return $reader->read($config);
    }
}
