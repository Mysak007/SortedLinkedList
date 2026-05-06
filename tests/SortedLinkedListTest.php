<?php

declare(strict_types=1);

namespace Dolezal\SortedLinkedList\Tests;

use Dolezal\SortedLinkedList\Exception\TypeMismatchException;
use Dolezal\SortedLinkedList\ListType;
use Dolezal\SortedLinkedList\SortedLinkedList;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeError;

#[CoversClass(SortedLinkedList::class)]
final class SortedLinkedListTest extends TestCase
{
    // --- Constructor ---

    public function testConstructorWithInvalidTypeThrows(): void
    {
        $reflection = new \ReflectionClass(SortedLinkedList::class);

        $this->expectException(TypeError::class);
        $reflection->newInstanceArgs(['float']);
    }

    // --- Empty list ---

    public function testEmptyListHasZeroCount(): void
    {
        $list = new SortedLinkedList(ListType::Integer);

        self::assertCount(0, $list);
        self::assertSame([], $list->toArray());
    }

    public function testDeleteOnEmptyListIsNoop(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->delete(1);

        self::assertCount(0, $list);
    }

    // --- Insertion / sorting ---

    /**
     * @param list<int|string> $input
     * @param list<int|string> $expected
     */
    #[DataProvider('provideInsertCases')]
    public function testInsertValuesAreSorted(ListType $type, array $input, array $expected): void
    {
        $list = new SortedLinkedList($type);

        foreach ($input as $value) {
            $list->insert($value);
        }

        self::assertSame($expected, $list->toArray());
    }

    public function testInsertNegativeIntegersAreSorted(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(0);
        $list->insert(-5);
        $list->insert(-1);

        self::assertSame([-5, -1, 0], $list->toArray());
    }

    public function testInsertDuplicatesAreKept(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(2);
        $list->insert(2);
        $list->insert(1);

        self::assertSame([1, 2, 2], $list->toArray());
    }

    public function testInsertSingleElementCount(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(42);

        self::assertCount(1, $list);
    }

    // --- Type enforcement ---

    public function testInsertingStringIntoIntListThrows(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);

        $this->expectException(TypeMismatchException::class);
        $list->insert('foo');
    }

    public function testInsertingIntIntoStringListThrows(): void
    {
        $list = new SortedLinkedList(ListType::String);
        $list->insert('foo');

        $this->expectException(TypeMismatchException::class);
        $list->insert(1);
    }

    public function testTypeIsFixedAfterConstruction(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->delete(1);

        $this->expectException(TypeMismatchException::class);
        $list->insert('foo');
    }

    // --- Deletion ---

    public function testDeleteMiddleElement(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->insert(2);
        $list->insert(3);
        $list->delete(2);

        self::assertSame([1, 3], $list->toArray());
        self::assertCount(2, $list);
    }

    public function testDeleteHeadElement(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->insert(2);
        $list->delete(1);

        self::assertSame([2], $list->toArray());
    }

    public function testDeleteTailElement(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->insert(2);
        $list->delete(2);

        self::assertSame([1], $list->toArray());
    }

    public function testDeleteOnlyElement(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->delete(1);

        self::assertCount(0, $list);
        self::assertSame([], $list->toArray());
    }

    public function testDeleteAllDuplicates(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->insert(2);
        $list->insert(2);
        $list->insert(3);
        $list->delete(2);

        self::assertSame([1, 3], $list->toArray());
        self::assertCount(2, $list);
    }

    public function testDeleteNonExistentValueIsNoop(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->delete(99);

        self::assertSame([1], $list->toArray());
    }

    // --- Countable ---

    public function testCountReflectsInsertions(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(10);
        $list->insert(20);
        $list->insert(30);

        self::assertCount(3, $list);
    }

    public function testCountReflectsDeletions(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->insert(2);
        $list->delete(1);

        self::assertCount(1, $list);
    }

    // --- IteratorAggregate / Generator ---

    public function testGetIteratorReturnsTraversableValues(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(1);
        $list->insert(2);

        self::assertSame([1, 2], iterator_to_array($list->getIterator(), false));
    }

    public function testIteratorYieldsSortedValues(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(30);
        $list->insert(10);
        $list->insert(20);

        $collected = [];

        foreach ($list as $value) {
            $collected[] = $value;
        }

        self::assertSame([10, 20, 30], $collected);
    }

    public function testIteratorOnEmptyListYieldsNothing(): void
    {
        $list = new SortedLinkedList(ListType::Integer);

        $collected = [];

        foreach ($list as $value) {
            $collected[] = $value;
        }

        self::assertSame([], $collected);
    }

    public function testIteratorCanBeConsumedMultipleTimes(): void
    {
        $list = new SortedLinkedList(ListType::Integer);
        $list->insert(3);
        $list->insert(1);
        $list->insert(2);

        $firstPass = iterator_to_array($list, false);
        $secondPass = iterator_to_array($list, false);

        self::assertSame([1, 2, 3], $firstPass);
        self::assertSame([1, 2, 3], $secondPass);
    }

    public function testLargeInsertionStress(): void
    {
        $list = new SortedLinkedList(ListType::Integer);

        for ($value = 10000; $value >= 1; $value--) {
            $list->insert($value);
        }

        self::assertCount(10000, $list);
        $values = $list->toArray();
        self::assertSame(1, $values[0]);
        self::assertSame(10000, $values[9999]);
    }

    /**
     * @return iterable<string, array{0: ListType, 1: list<int|string>, 2: list<int|string>}>
     */
    public static function provideInsertCases(): iterable
    {
        yield 'integers' => [ListType::Integer, [3, 1, 2], [1, 2, 3]];
        yield 'strings' => [ListType::String, ['banana', 'apple', 'cherry'], ['apple', 'banana', 'cherry']];
    }
}
