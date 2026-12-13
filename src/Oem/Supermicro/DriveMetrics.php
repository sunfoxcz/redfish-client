<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Oem\Supermicro;

use Sunfox\RedfishClient\Dto\Resource;

final readonly class DriveMetrics
{
    public ?float $temperature;
    public ?int $mediaErrCount;
    public ?int $otherErrCount;
    public ?int $smartEventReceived;

    public function __construct(Resource $drive)
    {
        $this->temperature = $drive->number('Oem.Supermicro.Temperature');
        $this->mediaErrCount = $drive->integer('Oem.Supermicro.MediaErrCount');
        $this->otherErrCount = $drive->integer('Oem.Supermicro.OtherErrCount');
        $this->smartEventReceived = $drive->integer('Oem.Supermicro.SmartEventReceived');
    }
}
