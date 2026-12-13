<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

use Sunfox\RedfishClient\Enum\Health;
use Sunfox\RedfishClient\Enum\State;

final readonly class Status
{
    public ?State $state;
    public ?Health $health;
    public ?Health $healthRollup;

    public function __construct(
        public ?string $rawState,
        public ?string $rawHealth,
        public ?string $rawHealthRollup,
    ) {
        $this->state = $rawState === null ? null : State::tryFrom($rawState) ?? State::Unknown;
        $this->health = $rawHealth === null ? null : Health::tryFrom($rawHealth) ?? Health::Unknown;
        $this->healthRollup = $rawHealthRollup === null ? null : Health::tryFrom($rawHealthRollup) ?? Health::Unknown;
    }
}
