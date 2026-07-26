<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Operations\ArrayOperations;
use App\Pipeline\Operations\Comparator;
use App\Pipeline\Operations\NumberOperations;
use App\Pipeline\Operations\StringOperations;
use PHPUnit\Framework\TestCase;

class ArrayOperationsTest extends TestCase
{
    private ArrayOperations $operations;

    protected function setUp(): void
    {
        $this->operations = new ArrayOperations(
            new StringOperations,
            new NumberOperations,
            new Comparator,
        );
    }

    public function test_sort_ascending_by_default(): void
    {
        $this->assertSame([1, 2, 3], $this->operations->apply('sort', [3, 1, 2]));
    }

    public function test_sort_descending(): void
    {
        $this->assertSame([3, 2, 1], $this->operations->apply('sort', [3, 1, 2], ['direction' => 'desc']));
    }

    public function test_unique_removes_duplicates(): void
    {
        $this->assertSame(['a', 'b'], $this->operations->apply('unique', ['a', 'b', 'a']));
    }

    public function test_length_returns_element_count(): void
    {
        $this->assertSame(3, $this->operations->apply('length', ['a', 'b', 'c']));
    }

    public function test_map_applies_a_string_operation_to_each_element(): void
    {
        $this->assertSame(
            ['A', 'B'],
            $this->operations->apply('map', ['a', 'b'], ['with' => ['operation' => 'uppercase']]),
        );
    }

    public function test_map_applies_a_number_operation_to_each_element(): void
    {
        $this->assertSame(
            [10, 20],
            $this->operations->apply('map', [5, 10], ['with' => ['operation' => 'multiply', 'value' => 2]]),
        );
    }

    public function test_filter_keeps_matching_elements(): void
    {
        $this->assertSame(
            [20, 30],
            $this->operations->apply('filter', [10, 20, 30], ['with' => ['operator' => '>=', 'value' => 20]]),
        );
    }

    public function test_map_requires_with_setting(): void
    {
        $this->expectException(NodeExecutionException::class);

        $this->operations->apply('map', ['a']);
    }

    public function test_non_array_values_are_rejected(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('expects an array');

        $this->operations->apply('sort', 'not-an-array');
    }
}
