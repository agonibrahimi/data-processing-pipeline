<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Nodes\FilterNodeHandler;
use App\Pipeline\Operations\Comparator;
use PHPUnit\Framework\TestCase;

class FilterNodeHandlerTest extends TestCase
{
    private FilterNodeHandler $handler;

    protected function setUp(): void
    {
        $this->handler = new FilterNodeHandler(new Comparator);
    }

    public function test_keeps_documents_matching_a_numeric_condition(): void
    {
        $result = $this->handler->handle(
            [['name' => 'ana', 'age' => 22], ['name' => 'bob', 'age' => 17], ['name' => 'cleo', 'age' => 30]],
            ['field' => 'age', 'operator' => '>=', 'value' => 18],
        );

        $this->assertSame(
            [['name' => 'ana', 'age' => 22], ['name' => 'cleo', 'age' => 30]],
            $result,
        );
    }

    public function test_supports_string_matching_operators(): void
    {
        $result = $this->handler->handle(
            [['name' => 'Anna'], ['name' => 'Bob'], ['name' => 'Andrea']],
            ['field' => 'name', 'operator' => 'STARTS_WITH', 'value' => 'An'],
        );

        $this->assertSame([['name' => 'Anna'], ['name' => 'Andrea']], $result);
    }

    public function test_equality_and_inequality(): void
    {
        $documents = [['status' => 'active'], ['status' => 'archived']];

        $this->assertSame(
            [['status' => 'active']],
            $this->handler->handle($documents, ['field' => 'status', 'operator' => '==', 'value' => 'active']),
        );

        $this->assertSame(
            [['status' => 'archived']],
            $this->handler->handle($documents, ['field' => 'status', 'operator' => '!=', 'value' => 'active']),
        );
    }

    public function test_can_filter_everything_out(): void
    {
        $result = $this->handler->handle(
            [['age' => 10]],
            ['field' => 'age', 'operator' => '>', 'value' => 99],
        );

        $this->assertSame([], $result);
    }

    public function test_document_missing_the_field_fails_the_node(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('missing field');

        $this->handler->handle(
            [['age' => 20], ['name' => 'no-age']],
            ['field' => 'age', 'operator' => '>', 'value' => 18],
        );
    }

    public function test_requires_field_operator_and_value(): void
    {
        $this->expectException(NodeExecutionException::class);

        $this->handler->handle([], ['field' => 'age', 'operator' => '>']);
    }
}
