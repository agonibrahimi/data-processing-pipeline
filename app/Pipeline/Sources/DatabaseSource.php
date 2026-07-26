<?php

namespace App\Pipeline\Sources;

use App\Pipeline\Contracts\DataSource;
use App\Pipeline\Exceptions\NodeExecutionException;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * Reads documents from a database table.
 *
 * Config: table — the table to select from (all rows, all columns).
 */
class DatabaseSource implements DataSource
{
    public function __construct(
        private readonly ConnectionInterface $connection,
    ) {}

    public function read(array $config): array
    {
        $table = $config['table']
            ?? throw new NodeExecutionException('Database import requires a [table] setting.');

        try {
            return $this->connection
                ->table((string) $table)
                ->get()
                ->map(fn (object $row): array => (array) $row)
                ->all();
        } catch (Throwable $e) {
            throw new NodeExecutionException("Database import from table [{$table}] failed: {$e->getMessage()}");
        }
    }
}
