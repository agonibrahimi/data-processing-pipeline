<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Nodes\SortNodeHandler;
use PHPUnit\Framework\TestCase;

class SortNodeHandlerTest extends TestCase
{
    private SortNodeHandler $handler;

    protected function setUp(): void
    {
        $this->handler = new SortNodeHandler;
    }

    public function test_sorts_ascending_by_default(): void
    {
        $result = $this->handler->handle(
            [['age' => 30], ['age' => 17], ['age' => 22]],
            ['field' => 'age'],
        );

        $this->assertSame([['age' => 17], ['age' => 22], ['age' => 30]], $result);
    }

    public function test_sorts_descending(): void
    {
        $result = $this->handler->handle(
            [['age' => 30], ['age' => 17], ['age' => 22]],
            ['field' => 'age', 'direction' => 'desc'],
        );

        $this->assertSame([['age' => 30], ['age' => 22], ['age' => 17]], $result);
    }

    public function test_sorts_string_fields(): void
    {
        $result = $this->handler->handle(
            [['name' => 'cleo'], ['name' => 'ana'], ['name' => 'bob']],
            ['field' => 'name'],
        );

        $this->assertSame([['name' => 'ana'], ['name' => 'bob'], ['name' => 'cleo']], $result);
    }

    public function test_other_fields_travel_with_their_document(): void
    {
        $result = $this->handler->handle(
            [['name' => 'bob', 'age' => 30], ['name' => 'ana', 'age' => 22]],
            ['field' => 'age'],
        );

        $this->assertSame([['name' => 'ana', 'age' => 22], ['name' => 'bob', 'age' => 30]], $result);
    }

    public function test_invalid_direction_fails(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('asc] or [desc');

        $this->handler->handle([['age' => 1]], ['field' => 'age', 'direction' => 'sideways']);
    }

    public function test_missing_field_fails(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('missing field');

        $this->handler->handle([['age' => 1], ['name' => 'no-age']], ['field' => 'age']);
    }

    public function test_array_values_cannot_be_sorted(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('value is an array');

        $this->handler->handle([['tags' => ['a']], ['tags' => ['b']]], ['field' => 'tags']);
    }
}
