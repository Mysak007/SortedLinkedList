# SortedLinkedList

A type-safe sorted singly linked list for PHP 8.2+.

## Installation

```bash
composer require dolezal/sorted-linked-list
```

## Usage

```php
<?php

declare(strict_types=1);

use Dolezal\SortedLinkedList\ListType;
use Dolezal\SortedLinkedList\SortedLinkedList;

$list = new SortedLinkedList(ListType::Integer);
$list->insert(3);
$list->insert(1);
$list->insert(2);

var_dump($list->toArray()); // [1, 2, 3]
```

For string values:

```php
$list = new SortedLinkedList(ListType::String);
$list->insert('banana');
$list->insert('apple');
```

Trying to insert a value with a different type than the list type throws `TypeMismatchException`.

## Complexity

- `insert()` - O(n)
- `delete()` - O(n)
- `count()` - O(1)
- Iteration (`foreach`) - O(n), O(1) extra memory via `Generator`

## Development

```bash
composer check
```
