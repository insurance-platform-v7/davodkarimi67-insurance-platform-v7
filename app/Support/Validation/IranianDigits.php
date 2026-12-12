<?php

namespace App\Support\Validation;

final class IranianDigits
{
    public static function normalize(string $value): string
    {
        $persian = [];
        $arabic = [];

        for ($i = 0; $i <= 9; $i++) {
            $persian[mb_chr(0x06F0 + $i, 'UTF-8')] = (string) $i;
            $arabic[mb_chr(0x0660 + $i, 'UTF-8')] = (string) $i;
        }

        return strtr($value, $persian + $arabic);
    }
}
