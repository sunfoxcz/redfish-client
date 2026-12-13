<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

final readonly class LogEntry extends Resource
{
    public ?string $created;
    public ?string $severity;
    public ?string $message;
    public ?string $messageId;
    public ?string $entryType;
    public ?string $entryCode;
    public ?int $sensorNumber;
    public ?string $sensorType;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->created = $this->text('Created');
        $this->severity = $this->text('Severity');
        $this->message = $this->text('Message');
        $this->messageId = $this->text('MessageId');
        $this->entryType = $this->text('EntryType');
        $this->entryCode = $this->text('EntryCode');
        $this->sensorNumber = $this->integer('SensorNumber');
        $this->sensorType = $this->text('SensorType') ?? $this->text('OemSensorType');
    }
}
