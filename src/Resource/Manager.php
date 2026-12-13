<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\NetworkInterface;

final readonly class Manager extends LinkedResource
{
    /** @return Collection<LogService> */
    public function getLogServices(): Collection
    {
        return $this->children(LogService::class, 'LogServices');
    }

    /** @return Collection<NetworkInterface> */
    public function getEthernetInterfaces(): Collection
    {
        return $this->children(NetworkInterface::class, 'EthernetInterfaces');
    }

    /** @return Collection<ComputerSystem> */
    public function getSystems(): Collection
    {
        return $this->children(ComputerSystem::class, 'Links.ManagerForServers');
    }
}
