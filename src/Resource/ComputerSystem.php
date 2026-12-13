<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\NetworkInterface;
use Sunfox\RedfishClient\Dto\Processor;
use Sunfox\RedfishClient\Dto\Resource;
use Sunfox\RedfishClient\Enum\PowerState;
use Sunfox\RedfishClient\Http\Transport;
use Sunfox\RedfishClient\Oem\Supermicro\NodeManager;

final readonly class ComputerSystem extends LinkedResource
{
    public PowerState $powerState;
    public ?string $rawPowerState;
    public ?string $uuid;
    public ?string $biosVersion;
    public ?string $indicatorLED;
    public ?int $processorCount;
    public ?int $totalMemoryGiB;
    public ?string $bootTarget;

    public function __construct(Resource $snapshot, Transport $transport)
    {
        parent::__construct($snapshot, $transport);
        $this->rawPowerState = $this->text('PowerState');
        $this->powerState = PowerState::fromString($this->rawPowerState ?? 'Unknown');
        $this->uuid = $this->text('UUID');
        $this->biosVersion = $this->text('BiosVersion');
        $this->indicatorLED = $this->text('IndicatorLED');
        $this->processorCount = $this->integer('ProcessorSummary.Count');
        $this->totalMemoryGiB = $this->integer('MemorySummary.TotalSystemMemoryGiB');
        $this->bootTarget = $this->text('Boot.BootSourceOverrideTarget');
    }

    /** @return Collection<NodeManager> */
    public function getNodeManagers(): Collection
    {
        return $this->children(NodeManager::class, 'Oem.Supermicro.NodeManager', 'Oem.Supermicro.SmcNodeManager');
    }

    /** @return Collection<Processor> */
    public function getProcessors(): Collection
    {
        return $this->children(Processor::class, 'Processors');
    }

    /** @return Collection<MemoryModule> */
    public function getMemoryModules(): Collection
    {
        return $this->children(MemoryModule::class, 'Memory');
    }

    /** @return Collection<NetworkInterface> */
    public function getEthernetInterfaces(): Collection
    {
        return $this->children(NetworkInterface::class, 'EthernetInterfaces');
    }

    /** @return Collection<NetworkAdapter> */
    public function getNetworkInterfaces(): Collection
    {
        return $this->children(NetworkAdapter::class, 'NetworkInterfaces');
    }

    /** @return Collection<StorageController> */
    public function getStorageControllers(): Collection
    {
        return $this->children(StorageController::class, 'Storage');
    }

    /** @return Collection<Resource> */
    public function getSimpleStorage(): Collection
    {
        return $this->children(Resource::class, 'SimpleStorage');
    }

    /** @return Collection<Resource> */
    public function getBootOptions(): Collection
    {
        return $this->children(Resource::class, 'Boot.BootOptions');
    }

    /** @return Collection<LogService> */
    public function getLogServices(): Collection
    {
        return $this->children(LogService::class, 'LogServices');
    }

    /** @return Collection<Resource> */
    public function getProcessorMetrics(): Collection
    {
        return $this->children(Resource::class, 'ProcessorSummary.Metrics');
    }

    /** @return Collection<Resource> */
    public function getMemoryMetrics(): Collection
    {
        return $this->children(Resource::class, 'MemorySummary.Metrics');
    }

    /** @return Collection<Chassis> */
    public function getAllChassis(): Collection
    {
        return $this->children(Chassis::class, 'Links.Chassis');
    }

    /** @return Collection<Manager> */
    public function getManagers(): Collection
    {
        return $this->children(Manager::class, 'Links.ManagedBy');
    }
}
