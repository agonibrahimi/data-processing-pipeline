<?php

namespace Tests\Unit\Pipeline;

use App\Pipeline\Exceptions\NodeExecutionException;
use App\Pipeline\Operations\Comparator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ComparatorTest extends TestCase
{
    private Comparator $comparator;

    protected function setUp(): void
    {
        $this->comparator = new Comparator;
    }

    /**
     * @return array<string, array{mixed, string, mixed, bool}>
     */
    public static function comparisons(): array
    {
        return [
            'equal' => [18, '==', 18, true],
            'not equal' => [18, '!=', 21, true],
            'less than' => [17, '<', 18, true],
            'greater than' => [21, '>', 18, true],
            'lte (equal)' => [18, '<=', 18, true],
            'gte (greater)' => [21, '>=', 18, true],
            'gte fails' => [17, '>=', 18, false],
            'contains' => ['hello world', 'CONTAINS', 'lo wo', true],
            'contains fails' => ['hello', 'CONTAINS', 'xyz', false],
            'starts with' => ['hello', 'STARTS_WITH', 'he', true],
            'ends with' => ['hello', 'ENDS_WITH', 'lo', true],
        ];
    }

    #[DataProvider('comparisons')]
    public function test_comparisons(mixed $left, string $operator, mixed $right, bool $expected): void
    {
        $this->assertSame($expected, $this->comparator->compare($left, $operator, $right));
    }

    public function test_string_operators_reject_non_strings(): void
    {
        $this->expectException(NodeExecutionException::class);

        $this->comparator->compare(42, 'CONTAINS', '4');
    }

    public function test_unknown_operator_is_rejected(): void
    {
        $this->expectException(NodeExecutionException::class);

        $this->comparator->compare(1, '<>', 2);
    }
}
