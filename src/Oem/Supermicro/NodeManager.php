<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Oem\Supermicro;

use Sunfox\RedfishClient\Dto\Resource;

final readonly class NodeManager extends Resource
{
    /** @var list<Resource> */
    public array $statistics;

    /** @var list<Resource> */
    public array $policies;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->statistics = $this->group('Statistics', Resource::class);
        $this->policies = $this->group('Policy', Resource::class);
    }
}
