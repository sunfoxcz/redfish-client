<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

final readonly class NetworkInterface extends Resource
{
    public ?string $macAddress;
    public ?string $linkStatus;
    public ?int $speedMbps;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->macAddress = $this->text('MACAddress');
        $this->linkStatus = $this->text('LinkStatus');
        $this->speedMbps = $this->integer('SpeedMbps');
    }
}
