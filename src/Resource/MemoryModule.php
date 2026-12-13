<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Resource;
use Sunfox\RedfishClient\Http\Transport;

final readonly class MemoryModule extends LinkedResource
{
    public ?int $capacityMiB;
    public ?int $operatingSpeedMhz;
    public ?string $memoryDeviceType;
    public ?string $deviceLocator;
    public ?string $partNumber;
    public ?int $rankCount;
    public ?string $errorCorrection;
    public ?int $socket;
    public ?int $channel;
    public ?int $slot;

    public function __construct(Resource $snapshot, Transport $transport)
    {
        parent::__construct($snapshot, $transport);
        $this->capacityMiB = $this->integer('CapacityMiB');
        $this->operatingSpeedMhz = $this->integer('OperatingSpeedMhz');
        $this->memoryDeviceType = $this->text('MemoryDeviceType');
        $this->deviceLocator = $this->text('DeviceLocator');
        $this->partNumber = $this->text('PartNumber');
        $this->rankCount = $this->integer('RankCount');
        $this->errorCorrection = $this->text('ErrorCorrection');
        $this->socket = $this->integer('MemoryLocation.Socket');
        $this->channel = $this->integer('MemoryLocation.Channel');
        $this->slot = $this->integer('MemoryLocation.Slot');
    }

    /** @return Collection<Resource> */
    public function getMetrics(): Collection
    {
        return $this->children(Resource::class, 'Metrics');
    }
}
