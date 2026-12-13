<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Resource;

final readonly class PcieDevice extends LinkedResource
{
    /** @return Collection<Resource> */
    public function getFunctions(): Collection
    {
        return $this->children(Resource::class, 'PCIeFunctions');
    }
}
