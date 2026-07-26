<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Contracts\DataDestination;
use App\Pipeline\Destinations\JsonFileDestination;
use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Nodes\ExportNodeHandler;
use PHPUnit\Framework\TestCase;

class ExportNodeHandlerTest extends TestCase
{
    public function test_writes_to_the_configured_destination_and_passes_documents_through(): void
    {
        $spy = new class implements DataDestination
        {
            /** @var array<int, array<string, mixed>> */
            public array $written = [];

            public function write(array $documents, array $config): void
            {
                $this->written = $documents;
            }
        };

        $handler = new ExportNodeHandler(['file' => $spy]);
        $documents = [['id' => 1], ['id' => 2]];

        $result = $handler->handle($documents, ['destination' => 'file', 'path' => 'out.json']);

        $this->assertSame($documents, $result, 'export must pass documents through unchanged');
        $this->assertSame($documents, $spy->written);
    }

    public function test_unknown_destination_fails(): void
    {
        $handler = new ExportNodeHandler([]);

        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('Unknown export destination');

        $handler->handle([], ['destination' => 'ftp']);
    }

    public function test_missing_destination_setting_fails(): void
    {
        $handler = new ExportNodeHandler([]);

        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('requires a [destination]');

        $handler->handle([], []);
    }

    public function test_json_file_destination_writes_a_json_array(): void
    {
        $dir = sys_get_temp_dir().'/pipeline-export-'.uniqid();

        $destination = new JsonFileDestination($dir);
        $destination->write([['name' => 'ana']], ['path' => 'nested/out.json']);

        try {
            $written = json_decode((string) file_get_contents($dir.'/nested/out.json'), true);

            $this->assertSame([['name' => 'ana']], $written);
        } finally {
            unlink($dir.'/nested/out.json');
            rmdir($dir.'/nested');
            rmdir($dir);
        }
    }

    public function test_json_file_destination_requires_a_path(): void
    {
        $destination = new JsonFileDestination(sys_get_temp_dir());

        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('requires a [path]');

        $destination->write([], []);
    }
}
