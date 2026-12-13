<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

final readonly class Power extends Resource
{
    /** @var list<PowerControl> */
    public array $controls;
    /** @var list<PowerSupply> */
    public array $supplies;
    /** @var list<Voltage> */
    public array $voltages;
    /** @var list<Resource> */
    public array $redundancy;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->controls = $this->group('PowerControl', PowerControl::class);
        $this->supplies = $this->group('PowerSupplies', PowerSupply::class);
        $this->voltages = $this->group('Voltages', Voltage::class);
        $this->redundancy = $this->group('Redundancy', Resource::class);
    }
}
