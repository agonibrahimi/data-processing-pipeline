<?php

namespace App\Pipeline\Contracts;

use App\Pipeline\Exceptions\NodeExecutionException;

interface DataSource
{
    /**
     * Load a list of JSON documents from an external source.
     *
     * @param  array<string, mixed>  $config  source-specific settings
     * @return array<int, array<string, mixed>>
     *
     * @throws NodeExecutionException when the source cannot be read
     */
    public function read(array $config): array;
}
