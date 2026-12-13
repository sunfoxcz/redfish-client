<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

final readonly class Thermal extends Resource
{
    /** @var list<Fan> */
    public array $fans;
    /** @var list<Temperature> */
    public array $temperatures;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->fans = $this->group('Fans', Fan::class);
        $this->temperatures = $this->group('Temperatures', Temperature::class);
    }
}
