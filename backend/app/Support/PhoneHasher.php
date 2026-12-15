<?php

namespace App\Support;

/** Normalises Malawian phone numbers and produces a keyed hash so encrypted numbers can still be matched. */
class PhoneHasher
{
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '265'.substr($digits, 1);
        } elseif (strlen($digits) === 9) {
            $digits = '265'.$digits;
        }

        return '+'.$digits;
    }

    public static function hash(string $phone): string
    {
        return hash_hmac('sha256', self::normalize($phone), (string) config('app.key'));
    }
}
