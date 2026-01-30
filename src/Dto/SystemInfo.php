<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

use Sunfox\RedfishClient\Enum\PowerState;

readonly class SystemInfo
{
    public function __construct(
        public PowerState $powerState,
        public ?string $manufacturer = null,
        public ?string $model = null,
        public ?string $serialNumber = null,
        public ?string $uuid = null,
        public ?string $biosVersion = null,
        public ?int $totalMemoryGiB = null,
        public ?int $processorCount = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $memoryGiB = null;
        if (
            isset($data['MemorySummary'])
            && is_array($data['MemorySummary'])
            && isset($data['MemorySummary']['TotalSystemMemoryGiB'])
            && is_numeric($data['MemorySummary']['TotalSystemMemoryGiB'])
        ) {
            $memoryGiB = (int) $data['MemorySummary']['TotalSystemMemoryGiB'];
        }

        $processorCount = null;
        if (
            isset($data['ProcessorSummary'])
            && is_array($data['ProcessorSummary'])
            && isset($data['ProcessorSummary']['Count'])
            && is_numeric($data['ProcessorSummary']['Count'])
        ) {
            $processorCount = (int) $data['ProcessorSummary']['Count'];
        }

        $powerState = $data['PowerState'] ?? 'Unknown';
        $manufacturer = $data['Manufacturer'] ?? null;
        $model = $data['Model'] ?? null;
        $serialNumber = $data['SerialNumber'] ?? null;
        $uuid = $data['UUID'] ?? null;
        $biosVersion = $data['BiosVersion'] ?? null;

        return new self(
            powerState: PowerState::fromString(is_string($powerState) ? $powerState : 'Unknown'),
            manufacturer: is_string($manufacturer) ? $manufacturer : null,
            model: is_string($model) ? $model : null,
            serialNumber: is_string($serialNumber) ? $serialNumber : null,
            uuid: is_string($uuid) ? $uuid : null,
            biosVersion: is_string($biosVersion) ? $biosVersion : null,
            totalMemoryGiB: $memoryGiB,
            processorCount: $processorCount,
        );
    }
}
