<?php

namespace App\Pipeline\Destinations;

use App\Pipeline\Contracts\DataDestination;
use App\Pipeline\Exceptions\NodeExecutionException;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * Inserts documents as rows into a database table.
 *
 * Nested arrays/objects are stored as JSON strings.
 *
 * Config: table — the table to insert into.
 */
class DatabaseDestination implements DataDestination
{
    public function __construct(
        private readonly ConnectionInterface $connection,
    ) {}

    public function write(array $documents, array $config): void
    {
        $table = $config['table']
            ?? throw new NodeExecutionException('Database export requires a [table] setting.');

        if ($documents === []) {
            return;
        }

        $rows = array_map(
            fn (array $document): array => array_map(
                fn (mixed $value): mixed => is_array($value) ? json_encode($value) : $value,
                $document,
            ),
            $documents,
        );

        try {
            $this->connection->table((string) $table)->insert($rows);
        } catch (Throwable $e) {
            throw new NodeExecutionException("Database export to table [{$table}] failed: {$e->getMessage()}");
        }
    }
}
