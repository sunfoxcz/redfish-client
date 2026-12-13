<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

use Sunfox\RedfishClient\Oem\Supermicro\DriveMetrics;

final readonly class Drive extends Resource
{
    public ?string $statusIndicator;
    public ?bool $failurePredicted;
    public ?int $capacityBytes;
    public ?string $mediaType;
    public ?string $protocol;
    public ?string $revision;
    public ?string $partNumber;
    public ?int $blockSizeBytes;
    public ?float $capableSpeedGbs;
    public ?DriveMetrics $supermicro;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->statusIndicator = $this->text('StatusIndicator');
        $this->failurePredicted = $this->flag('FailurePredicted');
        $this->capacityBytes = $this->integer('CapacityBytes');
        $this->mediaType = $this->text('MediaType');
        $this->protocol = $this->text('Protocol');
        $this->revision = $this->text('Revision');
        $this->partNumber = $this->text('PartNumber');
        $this->blockSizeBytes = $this->integer('BlockSizeBytes');
        $this->capableSpeedGbs = $this->number('CapableSpeedGbs');
        $this->supermicro = is_array($this->value('Oem.Supermicro')) ? new DriveMetrics($this) : null;
    }
}
