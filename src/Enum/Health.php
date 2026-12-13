<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Enum;

enum Health: string
{
    case OK = 'OK';
    case Warning = 'Warning';
    case Critical = 'Critical';
    case Unknown = 'Unknown';
}
