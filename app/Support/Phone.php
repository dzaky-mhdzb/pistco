<?php

namespace App\Support;

class Phone
{
    /** Pola no. HP Indonesia: 08xx / 628xx / +628xx, total 10–15 digit. */
    public const REGEX = '/^(\+62|62|0)8[0-9]{7,12}$/';

    /** Samakan format menjadi 08xxxxxxxxx supaya pencarian pesanan konsisten. */
    public static function normalize(?string $hp): string
    {
        $hp = preg_replace('/[\s\-().]/', '', (string) $hp);

        if (str_starts_with($hp, '+62')) {
            return '0'.substr($hp, 3);
        }
        if (str_starts_with($hp, '62')) {
            return '0'.substr($hp, 2);
        }

        return $hp;
    }
}
