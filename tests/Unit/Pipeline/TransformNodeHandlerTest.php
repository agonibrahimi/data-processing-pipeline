<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Nodes\TransformNodeHandler;
use App\Pipeline\Operations\ArrayOperations;
use App\Pipeline\Operations\Comparator;
use App\Pipeline\Operations\NumberOperations;
use App\Pipeline\Operations\StringOperations;
use PHPUnit\Framework\TestCase;

class TransformNodeHandlerTest extends TestCase
{
    private TransformNodeHandler $handler;

    protected function setUp(): void
    {
        $strings = new StringOperations;
        $numbers = new NumberOperations;

        $this->handler = new TransformNodeHandler(
            $strings,
            $numbers,
            new ArrayOperations($strings, $numbers, new Comparator),
        );
    }

    public function test_transforms_a_string_field_on_every_document(): void
    {
        $result = $this->handler->handle(
            [['name' => 'ana'], ['name' => 'bob']],
            ['field' => 'name', 'operation' => 'uppercase'],
        );

        $this->assertSame([['name' => 'ANA'], ['name' => 'BOB']], $result);
    }

    public function test_transforms_a_number_field(): void
    {
        $result = $this->handler->handle(
            [['age' => 20]],
            ['field' => 'age', 'operation' => 'add', 'value' => 5],
        );

        $this->assertSame([['age' => 25]], $result);
    }

    public function test_transforms_an_array_field(): void
    {
        $result = $this->handler->handle(
            [['tags' => ['b', 'a', 'b']]],
            ['field' => 'tags', 'operation' => 'unique'],
        );

        $this->assertSame([['tags' => ['b', 'a']]], $result);
    }

    public function test_type_mismatch_fails_the_node(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('expects a numeric');

        $this->handler->handle(
            [['age' => 'twenty']],
            ['field' => 'age', 'operation' => 'multiply', 'value' => 2],
        );
    }

    public function test_missing_field_fails_the_node(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('missing field');

        $this->handler->handle(
            [['name' => 'ana']],
            ['field' => 'age', 'operation' => 'increment'],
        );
    }

    public function test_untouched_fields_are_preserved(): void
    {
        $result = $this->handler->handle(
            [['name' => 'ana', 'age' => 20]],
            ['field' => 'name', 'operation' => 'uppercase'],
        );

        $this->assertSame([['name' => 'ANA', 'age' => 20]], $result);
    }

    public function test_requires_field_and_operation(): void
    {
        $this->expectException(NodeExecutionException::class);

        $this->handler->handle([['name' => 'ana']], ['operation' => 'uppercase']);
    }
}
