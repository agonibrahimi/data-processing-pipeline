<?php

namespace App\Pipeline\Destinations;

use App\Pipeline\Contracts\DataDestination;
use App\Pipeline\Exceptions\NodeExecutionException;

/**
 * Writes documents as a JSON array to a file.
 *
 * Config: path — relative to the configured base directory.
 */
class JsonFileDestination implements DataDestination
{
    public function __construct(
        private readonly string $basePath,
    ) {}

    public function write(array $documents, array $config): void
    {
        $path = $config['path']
            ?? throw new NodeExecutionException('File export requires a [path] setting.');

        $fullPath = $this->basePath.DIRECTORY_SEPARATOR.ltrim((string) $path, '/');
        $directory = dirname($fullPath);

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true)) {
            throw new NodeExecutionException("Could not create export directory for [{$path}].");
        }

        $json = json_encode($documents, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if ($json === false || @file_put_contents($fullPath, $json) === false) {
            throw new NodeExecutionException("Could not write export file [{$path}].");
        }
    }
}
