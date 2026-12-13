<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Resource;

final readonly class NetworkAdapter extends LinkedResource
{
    /** @return Collection<Resource> */
    public function getPorts(): Collection
    {
        return $this->children(Resource::class, 'NetworkPorts', 'Ports');
    }

    /** @return Collection<Resource> */
    public function getDeviceFunctions(): Collection
    {
        return $this->children(Resource::class, 'NetworkDeviceFunctions');
    }
}
