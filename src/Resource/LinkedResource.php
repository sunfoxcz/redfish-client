<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Resource;
use Sunfox\RedfishClient\Exception\RedfishException;
use Sunfox\RedfishClient\Http\Discovery;
use Sunfox\RedfishClient\Http\Transport;

abstract readonly class LinkedResource extends Resource
{
    public function __construct(Resource $snapshot, protected Transport $transport)
    {
        parent::__construct($snapshot->uri, $snapshot->data);
    }

    /**
     * @template T of Resource
     * @param class-string<T> $type
     * @return Collection<T>
     */
    protected function children(string $type, string ...$keys): Collection
    {
        $routes = array_map(static fn (string $key): array => [$key], array_values($keys));
        return (new Discovery($this->transport))->collect($type, $routes, $this);
    }

    protected function related(string $key): Resource
    {
        $link = $this->link($key) ?? throw new RedfishException("Missing {$key} link");
        return $this->transport->get($link);
    }
}
