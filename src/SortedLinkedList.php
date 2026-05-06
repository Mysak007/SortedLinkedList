<?php

declare(strict_types=1);

namespace Dolezal\SortedLinkedList;

use Countable;
use Dolezal\SortedLinkedList\Exception\TypeMismatchException;
use Generator;
use IteratorAggregate;
use LogicException;

/**
 * @implements IteratorAggregate<int, int|string>
 */
final class SortedLinkedList implements IteratorAggregate, Countable
{
    private ?Element $firstElement = null;

    /** @var int<0, max> */
    private int $count = 0;

    public function __construct(
        private readonly ListType $type,
    ) {}

    /**
     * @throws TypeMismatchException
     */
    public function insert(int|string $value): void
    {
        $valueType = $this->resolveType($value);

        if ($this->type !== $valueType) {
            throw new TypeMismatchException(
                sprintf('Cannot insert %s into a list of %s.', $valueType->value, $this->type->value),
            );
        }

        $element = new Element($value);
        $this->count++;

        if ($this->firstElement === null || $this->compare($value, $this->firstElement->value) <= 0) {
            $element->next = $this->firstElement;
            $this->firstElement = $element;

            return;
        }

        $current = $this->firstElement;

        while ($current->next !== null && $this->compare($value, $current->next->value) > 0) {
            $current = $current->next;
        }

        $element->next = $current->next;
        $current->next = $element;
    }

    public function delete(int|string $value): void
    {
        if ($this->type !== $this->resolveType($value)) {
            return;
        }

        $removed = 0;
        $dummy = new Element($value);
        $dummy->next = $this->firstElement;
        $current = $dummy;

        while ($current->next !== null) {
            $comparison = $this->compare($current->next->value, $value);

            if ($comparison > 0) {
                break;
            }

            if ($comparison === 0) {
                $current->next = $current->next->next;
                $removed++;

                continue;
            }

            $current = $current->next;
        }

        $this->firstElement = $dummy->next;

        if ($removed > $this->count) {
            throw new LogicException('Internal count invariant violated.');
        }

        for ($i = 0; $i < $removed; $i++) {
            if ($this->count === 0) {
                throw new LogicException('Internal count invariant violated.');
            }

            $this->count--;
        }
    }

    public function count(): int
    {
        return $this->count;
    }

    /**
     * @return Generator<int, int|string, mixed, void>
     */
    public function getIterator(): Generator
    {
        $current = $this->firstElement;

        while ($current !== null) {
            yield $current->value;
            $current = $current->next;
        }
    }

    /**
     * @return list<int|string>
     */
    public function toArray(): array
    {
        return iterator_to_array($this->getIterator(), false);
    }

    private function compare(int|string $a, int|string $b): int
    {
        return $a <=> $b;
    }

    private function resolveType(int|string $value): ListType
    {
        return is_int($value) ? ListType::Integer : ListType::String;
    }
}
