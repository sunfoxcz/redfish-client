<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Enum;

enum PowerState: string
{
    case On = 'On';
    case Off = 'Off';
    case PoweringOn = 'PoweringOn';
    case PoweringOff = 'PoweringOff';
    case Unknown = 'Unknown';

    public function isOn(): bool
    {
        return $this === self::On;
    }

    public function isOff(): bool
    {
        return $this === self::Off;
    }

    public static function fromString(string $value): self
    {
        return match (strtolower($value)) {
            'on' => self::On,
            'off' => self::Off,
            'poweringon' => self::PoweringOn,
            'poweringoff' => self::PoweringOff,
            default => self::Unknown,
        };
    }
}
