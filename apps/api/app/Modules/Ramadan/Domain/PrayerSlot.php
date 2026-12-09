<?php

namespace App\Modules\Ramadan\Domain;

enum PrayerSlot: string
{
    case Fajr = 'fajr';
    case Dhuhr = 'dhuhr';
    case Asr = 'asr';
    case Maghrib = 'maghrib';
    case Isha = 'isha';
    case Other = 'other';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $slot): string => $slot->value, self::cases());
    }
}
