<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Operations\NumberOperations;
use PHPUnit\Framework\TestCase;

class NumberOperationsTest extends TestCase
{
    private NumberOperations $operations;

    protected function setUp(): void
    {
        $this->operations = new NumberOperations;
    }

    public function test_increment(): void
    {
        $this->assertSame(6, $this->operations->apply('increment', 5));
    }

    public function test_add(): void
    {
        $this->assertSame(7, $this->operations->apply('add', 5, ['value' => 2]));
    }

    public function test_subtract(): void
    {
        $this->assertSame(3, $this->operations->apply('subtract', 5, ['value' => 2]));
    }

    public function test_multiply(): void
    {
        $this->assertSame(10, $this->operations->apply('multiply', 5, ['value' => 2]));
    }

    public function test_divide(): void
    {
        $this->assertSame(2.5, $this->operations->apply('divide', 5, ['value' => 2]));
    }

    public function test_divide_by_zero_fails(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('Division by zero');

        $this->operations->apply('divide', 5, ['value' => 0]);
    }

    public function test_round_with_precision(): void
    {
        $this->assertSame(3.14, $this->operations->apply('round', 3.14159, ['precision' => 2]));
    }

    public function test_pow(): void
    {
        $this->assertSame(8, $this->operations->apply('pow', 2, ['exponent' => 3]));
    }

    public function test_missing_operand_fails(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('requires a [value]');

        $this->operations->apply('add', 5);
    }

    public function test_non_numeric_values_are_rejected(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('expects a numeric');

        $this->operations->apply('add', 'five', ['value' => 2]);
    }

    public function test_numeric_strings_are_rejected_as_type_aware(): void
    {
        $this->expectException(NodeExecutionException::class);

        $this->operations->apply('increment', '5');
    }
}
