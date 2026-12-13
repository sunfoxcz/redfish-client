<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

final readonly class PowerControl extends Resource
{
    public ?string $memberId;
    public ?float $currentWatts;
    public ?float $minWatts;
    public ?float $maxWatts;
    public ?float $averageWatts;
    public ?float $intervalMinutes;
    /** @var list<string> */
    public array $relatedItems;

    /** @param array<array-key, mixed> $data */
    public function __construct(string $uri, array $data)
    {
        parent::__construct($uri, $data);
        $this->memberId = $this->text('MemberId');
        $this->currentWatts = $this->number('PowerConsumedWatts');
        $this->minWatts = $this->number('PowerMetrics.MinConsumedWatts');
        $this->maxWatts = $this->number('PowerMetrics.MaxConsumedWatts');
        $this->averageWatts = $this->number('PowerMetrics.AverageConsumedWatts');
        $this->intervalMinutes = $this->number('PowerMetrics.IntervalInMin');
        $this->relatedItems = $this->links('RelatedItem');
    }
}
