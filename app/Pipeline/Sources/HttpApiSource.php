<?php

namespace App\Pipeline\Sources;

use App\Pipeline\Contracts\DataSource;
use App\Pipeline\Exceptions\NodeExecutionException;
use Illuminate\Http\Client\Factory as HttpClient;
use Throwable;

/**
 * Reads documents from an HTTP API (GET request returning a JSON array).
 *
 * Config: url — the endpoint to fetch.
 */
class HttpApiSource implements DataSource
{
    public function __construct(
        private readonly HttpClient $http,
    ) {}

    public function read(array $config): array
    {
        $url = $config['url']
            ?? throw new NodeExecutionException('HTTP import requires a [url] setting.');

        try {
            $response = $this->http->accept('application/json')->get((string) $url);
        } catch (Throwable $e) {
            throw new NodeExecutionException("HTTP import from [{$url}] failed: {$e->getMessage()}");
        }

        if ($response->failed()) {
            throw new NodeExecutionException(
                "HTTP import from [{$url}] failed with status {$response->status()}.",
            );
        }

        $decoded = $response->json();

        if (! is_array($decoded) || ($decoded !== [] && ! array_is_list($decoded))) {
            throw new NodeExecutionException("HTTP import from [{$url}] must return a JSON array of documents.");
        }

        return $decoded;
    }
}
