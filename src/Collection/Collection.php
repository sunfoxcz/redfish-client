<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Collection;

use Sunfox\RedfishClient\Dto\Resource;

/**
 * @template T of Resource
 * @implements \IteratorAggregate<int, T>
 */
final readonly class Collection implements \IteratorAggregate, \Countable
{
    /**
     * @param list<T> $items
     * @param array<string, int> $errors HTTP status by URI, 0 for invalid links or responses
     */
    public function __construct(public array $items, public array $errors, public bool $advertised)
    {
    }

    public function count(): int
    {
        return count($this->items);
    }

    /** @return \Traversable<int, T> */
    public function getIterator(): \Traversable
    {
        yield from $this->items;
    }
}
