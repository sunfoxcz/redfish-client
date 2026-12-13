<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

final readonly class Processor extends Resource
{
    public ?string $socket;
    public ?int $totalCores;
    public ?int $totalThreads;
    public ?int $maxSpeedMHz;
    public ?float $maxTDPWatts;
    public ?string $processorArchitecture;
    public ?string $instructionSet;
    public ?string $microcode;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->socket = $this->text('Socket');
        $this->totalCores = $this->integer('TotalCores');
        $this->totalThreads = $this->integer('TotalThreads');
        $this->maxSpeedMHz = $this->integer('MaxSpeedMHz');
        $this->maxTDPWatts = $this->number('MaxTDPWatts');
        $this->processorArchitecture = $this->text('ProcessorArchitecture');
        $this->instructionSet = $this->text('InstructionSet');
        $this->microcode = $this->text('ProcessorId.MicrocodeInfo');
    }
}
