<?php

namespace App\Pipeline\Sources;

use App\Pipeline\Contracts\DataSource;
use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Reads documents from a JSON file containing an array of objects.
 *
 * Config: path — relative to the configured base directory.
 */
class JsonFileSource implements DataSource
{
    public function __construct(
        private readonly string $basePath,
    ) {}

    public function read(array $config): array
    {
        $path = $config['path']
            ?? throw new NodeExecutionException('File import requires a [path] setting.');

        $fullPath = $this->basePath.DIRECTORY_SEPARATOR.ltrim((string) $path, '/');

        if (! is_file($fullPath)) {
            throw new NodeExecutionException("Import file [{$path}] was not found.");
        }

        $decoded = json_decode((string) file_get_contents($fullPath), true);

        if (! is_array($decoded) || ($decoded !== [] && ! array_is_list($decoded))) {
            throw new NodeExecutionException("Import file [{$path}] must contain a JSON array of documents.");
        }

        return $decoded;
    }
}
