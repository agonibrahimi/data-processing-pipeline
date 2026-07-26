<?php

namespace App\Pipeline\Contracts;

use App\Pipeline\Exceptions\NodeExecutionException;

interface DataDestination
{
    /**
     * Persist a list of JSON documents to an external destination.
     *
     * @param  array<int, array<string, mixed>>  $documents
     * @param  array<string, mixed>  $config  destination-specific settings
     *
     * @throws NodeExecutionException when the destination cannot be written
     */
    public function write(array $documents, array $config): void;
}
