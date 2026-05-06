<?php

declare(strict_types=1);

namespace Dolezal\SortedLinkedList;

/**
 * @internal
 */
final class Element
{
    public ?Element $next = null;

    public function __construct(
        public readonly int|string $value,
    ) {}
}
