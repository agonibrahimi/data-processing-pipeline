<?php

namespace App\Pipeline\Nodes;

use App\Pipeline\Contracts\DataDestination;
use App\Pipeline\Contracts\NodeHandler;
use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Saves the current documents to an external destination.
 *
 * The documents pass through unchanged, so an export node can sit anywhere
 * in the pipeline and the run endpoint still returns the processed data.
 *
 * Config:
 *   destination: "file" | "database" (required)
 *   ...          destination-specific settings (path, table, ...)
 */
class ExportNodeHandler implements NodeHandler
{
    /**
     * @param  array<string, DataDestination>  $destinations  keyed by destination name
     */
    public function __construct(
        private readonly array $destinations,
    ) {}

    public function handle(array $documents, array $config): array
    {
        $destination = $config['destination']
            ?? throw new NodeExecutionException('Export node requires a [destination] setting.');

        $writer = $this->destinations[$destination]
            ?? throw new NodeExecutionException(sprintf(
                'Unknown export destination [%s]. Available: %s.',
                $destination, implode(', ', array_keys($this->destinations)),
            ));

        $writer->write($documents, $config);

        return $documents;
    }
}
