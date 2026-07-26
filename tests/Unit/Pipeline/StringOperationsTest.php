<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Operations\StringOperations;
use PHPUnit\Framework\TestCase;

class StringOperationsTest extends TestCase
{
    private StringOperations $operations;

    protected function setUp(): void
    {
        $this->operations = new StringOperations;
    }

    public function test_uppercase(): void
    {
        $this->assertSame('HELLO', $this->operations->apply('uppercase', 'hello'));
    }

    public function test_lowercase(): void
    {
        $this->assertSame('hello', $this->operations->apply('lowercase', 'HeLLo'));
    }

    public function test_trim(): void
    {
        $this->assertSame('hello', $this->operations->apply('trim', '  hello  '));
    }

    public function test_replace(): void
    {
        $this->assertSame(
            'goodbye world',
            $this->operations->apply('replace', 'hello world', ['search' => 'hello', 'replace' => 'goodbye']),
        );
    }

    public function test_replace_requires_search_and_replace_settings(): void
    {
        $this->expectException(NodeExecutionException::class);

        $this->operations->apply('replace', 'hello', ['search' => 'h']);
    }

    public function test_non_string_values_are_rejected(): void
    {
        $this->expectException(NodeExecutionException::class);
        $this->expectExceptionMessage('expects a string');

        $this->operations->apply('uppercase', 42);
    }

    public function test_unknown_operation_is_rejected(): void
    {
        $this->expectException(NodeExecutionException::class);

        $this->operations->apply('reverse', 'hello');
    }
}
