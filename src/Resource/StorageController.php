<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Resource;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Drive;
use Sunfox\RedfishClient\Dto\Resource;

final readonly class StorageController extends LinkedResource
{
    /** @return Collection<Drive> */
    public function getDrives(): Collection
    {
        return $this->children(Drive::class, 'Drives', 'Links.Drives');
    }

    /** @return Collection<Resource> */
    public function getVolumes(): Collection
    {
        return $this->children(Resource::class, 'Volumes');
    }
}
