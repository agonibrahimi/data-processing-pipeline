<?php

namespace App\Pipeline\Contracts;

use App\Pipeline\Exceptions\NodeExecutionException;

interface NodeHandler
{
    /**
     * Perform this node's single operation on a list of JSON documents.
     *
     * @param  array<int, array<string, mixed>>  $documents  the node's input
     * @param  array<string, mixed>  $config  node-specific settings
     * @return array<int, array<string, mixed>>  the node's output
     *
     * @throws NodeExecutionException when the node cannot complete its work
     */
    public function handle(array $documents, array $config): array;
}
