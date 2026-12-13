<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\LogEntry;

final readonly class LogService extends LinkedResource
{
    /** @return Collection<LogEntry> */
    public function getEntries(): Collection
    {
        return $this->children(LogEntry::class, 'Entries');
    }
}
