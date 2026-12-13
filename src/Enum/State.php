<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Enum;

enum State: string
{
    case Enabled = 'Enabled';
    case Disabled = 'Disabled';
    case StandbyOffline = 'StandbyOffline';
    case StandbySpare = 'StandbySpare';
    case InTest = 'InTest';
    case Starting = 'Starting';
    case Absent = 'Absent';
    case UnavailableOffline = 'UnavailableOffline';
    case Deferring = 'Deferring';
    case Quiesced = 'Quiesced';
    case Updating = 'Updating';
    case Qualified = 'Qualified';
    case Unqualified = 'Unqualified';
    case Degraded = 'Degraded';
    case Unknown = 'Unknown';
}
