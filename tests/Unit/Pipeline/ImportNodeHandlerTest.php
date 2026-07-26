<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Contracts\DataSource;
use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Nodes\ImportNodeHandler;
use App\Pipeline\Sources\JsonFileSource;
use PHPUnit\Framework\TestCase;

class ImportNodeHandlerTest extends TestCase
{
    public function test_delegates_to_the_configured_source(): void
    {
        $fakeSource = new class implements DataSource
        {
            public function read(array $config): array
            {
                return [['id' => 1, 'from' => $config['path']]];
            }
        };

        $handler = new ImportNodeHandler(['file' => $fakeSource]);

        $result = $handler->handle([], ['source' => 'file', 'path' => 'x.json']);

        $this->assertSame([['id' => 1, 'from' => 'x.json']], $result);
    }

    public function test_import_replaces_existing_documents(): void
    {
        $fakeSource = new class implements DataSource
        {
            public function read(array $config): array
            {
                return [['fresh' => true]];
            }
        };

        $handler = new ImportNodeHandler(['file' => $fakeSource]);

        $result = $handler->handle([['old' => true]], ['source' => 'file']);

        $this->assertSame([['fresh' => true]], $result);
    }

    public function test_unknown_source_fails(): void
    {
        $handler = new ImportNodeHandler([]);

        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('Unknown import source');

        $handler->handle([], ['source' => 'ftp']);
    }

    public function test_missing_source_setting_fails(): void
    {
        $handler = new ImportNodeHandler([]);

        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('requires a [source]');

        $handler->handle([], []);
    }

    public function test_json_file_source_reads_an_array_of_documents(): void
    {
        $dir = sys_get_temp_dir().'/pipeline-test-'.uniqid();
        mkdir($dir);
        file_put_contents($dir.'/users.json', json_encode([['name' => 'ana'], ['name' => 'bob']]));

        $source = new JsonFileSource($dir);

        $this->assertSame(
            [['name' => 'ana'], ['name' => 'bob']],
            $source->read(['path' => 'users.json']),
        );

        unlink($dir.'/users.json');
        rmdir($dir);
    }

    public function test_json_file_source_rejects_missing_files(): void
    {
        $source = new JsonFileSource(sys_get_temp_dir());

        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('was not found');

        $source->read(['path' => 'does-not-exist.json']);
    }

    public function test_json_file_source_rejects_non_array_json(): void
    {
        $dir = sys_get_temp_dir().'/pipeline-test-'.uniqid();
        mkdir($dir);
        file_put_contents($dir.'/object.json', json_encode(['not' => 'a list']));

        $source = new JsonFileSource($dir);

        try {
            $this->expectException(NodeExecutionException::class);
            $this->expectExceptionMessage('must contain a JSON array');

            $source->read(['path' => 'object.json']);
        } finally {
            unlink($dir.'/object.json');
            rmdir($dir);
        }
    }
}
