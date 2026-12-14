<?php

namespace App\Enums;

enum AssignedLevel: string
{
    case CallCentre = 'call_centre';
    case District = 'district';
    case Programme = 'programme';
    case National = 'national';

    public function label(): string
    {
        return match ($this) {
            self::CallCentre => 'Call centre',
            self::District => 'District',
            self::Programme => 'Programme',
            self::National => 'National',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::CallCentre => self::District,
            self::District, self::Programme => self::National,
            self::National => null,
        };
    }
}
