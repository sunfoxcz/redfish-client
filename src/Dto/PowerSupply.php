<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

final readonly class PowerSupply extends Resource
{
    public ?string $memberId;
    public ?float $inputWatts;
    public ?float $outputWatts;
    public ?float $lastPowerOutputWatts;
    public ?float $lineInputVoltage;
    public ?float $powerCapacityWatts;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->memberId = $this->text('MemberId');
        $this->inputWatts = $this->number('PowerInputWatts');
        $this->outputWatts = $this->number('PowerOutputWatts');
        $this->lastPowerOutputWatts = $this->number('LastPowerOutputWatts');
        $this->lineInputVoltage = $this->number('LineInputVoltage');
        $this->powerCapacityWatts = $this->number('PowerCapacityWatts');
    }
}
