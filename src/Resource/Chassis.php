<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Drive;
use Sunfox\RedfishClient\Dto\Power;
use Sunfox\RedfishClient\Dto\Resource;
use Sunfox\RedfishClient\Dto\Sensor;
use Sunfox\RedfishClient\Dto\Thermal;
use Sunfox\RedfishClient\Http\Transport;

final readonly class Chassis extends LinkedResource
{
    public ?string $chassisType;
    public ?string $indicatorLED;
    public ?string $intrusionSensor;
    public ?string $intrusionSensorReArm;
    public ?int $intrusionSensorNumber;

    public function __construct(Resource $snapshot, Transport $transport)
    {
        parent::__construct($snapshot, $transport);
        $this->chassisType = $this->text('ChassisType');
        $this->indicatorLED = $this->text('IndicatorLED');
        $this->intrusionSensor = $this->text('PhysicalSecurity.IntrusionSensor');
        $this->intrusionSensorReArm = $this->text('PhysicalSecurity.IntrusionSensorReArm');
        $this->intrusionSensorNumber = $this->integer('PhysicalSecurity.IntrusionSensorNumber');
    }

    public function getPower(): Power
    {
        $resource = $this->related('Power');
        return new Power($resource->uri, $resource->data);
    }

    public function getThermal(): Thermal
    {
        $resource = $this->related('Thermal');
        return new Thermal($resource->uri, $resource->data);
    }

    /** @return Collection<Drive> */
    public function getDrives(): Collection
    {
        return $this->children(Drive::class, 'Links.Drives', 'Drives');
    }

    /** @return Collection<Sensor> */
    public function getSensors(): Collection
    {
        return $this->children(Sensor::class, 'Sensors');
    }

    /** @return Collection<NetworkAdapter> */
    public function getNetworkAdapters(): Collection
    {
        return $this->children(NetworkAdapter::class, 'NetworkAdapters');
    }

    /** @return Collection<PcieDevice> */
    public function getPcieDevices(): Collection
    {
        return $this->children(PcieDevice::class, 'PCIeDevices');
    }

    /** @return Collection<Resource> */
    public function getPcieSlots(): Collection
    {
        return $this->children(Resource::class, 'PCIeSlots');
    }

    /** @return Collection<LogService> */
    public function getLogServices(): Collection
    {
        return $this->children(LogService::class, 'LogServices');
    }

    /** @return Collection<ComputerSystem> */
    public function getSystems(): Collection
    {
        return $this->children(ComputerSystem::class, 'Links.ComputerSystems');
    }
}
