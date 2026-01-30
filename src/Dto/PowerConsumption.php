<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

readonly class PowerConsumption
{
    public function __construct(
        public ?float $currentWatts = null,
        public ?float $minWatts = null,
        public ?float $maxWatts = null,
        public ?float $averageWatts = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $currentWatts = null;
        $minWatts = null;
        $maxWatts = null;
        $averageWatts = null;

        if (isset($data['PowerControl']) && is_array($data['PowerControl'])) {
            foreach ($data['PowerControl'] as $powerControl) {
                if (!is_array($powerControl)) {
                    continue;
                }
                if (isset($powerControl['PowerConsumedWatts']) && is_numeric($powerControl['PowerConsumedWatts'])) {
                    $currentWatts = (float) $powerControl['PowerConsumedWatts'];
                }
                if (isset($powerControl['PowerMetrics']) && is_array($powerControl['PowerMetrics'])) {
                    $metrics = $powerControl['PowerMetrics'];
                    $minWatts = isset($metrics['MinConsumedWatts']) && is_numeric($metrics['MinConsumedWatts'])
                        ? (float) $metrics['MinConsumedWatts']
                        : null;
                    $maxWatts = isset($metrics['MaxConsumedWatts']) && is_numeric($metrics['MaxConsumedWatts'])
                        ? (float) $metrics['MaxConsumedWatts']
                        : null;
                    $averageWatts = isset($metrics['AverageConsumedWatts']) && is_numeric($metrics['AverageConsumedWatts'])
                        ? (float) $metrics['AverageConsumedWatts']
                        : null;
                }
                break;
            }
        }

        return new self(
            currentWatts: $currentWatts,
            minWatts: $minWatts,
            maxWatts: $maxWatts,
            averageWatts: $averageWatts,
        );
    }
}
