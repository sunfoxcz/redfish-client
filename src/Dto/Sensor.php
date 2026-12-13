<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

readonly class Sensor extends Resource
{
    public ?float $reading;
    public ?string $readingUnits;
    public ?string $physicalContext;
    public ?int $sensorNumber;
    public ?string $readingType;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->reading = $this->number('Reading')
            ?? $this->number('ReadingCelsius')
            ?? $this->number('ReadingVolts');
        $this->readingUnits = $this->text('ReadingUnits')
            ?? (array_key_exists('ReadingCelsius', $data) ? 'Cel' : null)
            ?? (array_key_exists('ReadingVolts', $data) ? 'V' : null);
        $this->physicalContext = $this->text('PhysicalContext');
        $this->sensorNumber = $this->integer('SensorNumber');
        $this->readingType = $this->text('ReadingType');
    }
}
