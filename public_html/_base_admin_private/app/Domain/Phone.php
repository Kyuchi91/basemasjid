<?php

namespace App\Domain;

final class Phone
{
    public static function normalize(string $value): ?string
    {
        $value = preg_replace('/[\s().-]+/', '', $value);
        if (str_starts_with($value, '00')) {
            $value = '+'.substr($value, 2);
        } elseif (str_starts_with($value, '0')) {
            $value = '+60'.substr($value, 1);
        } elseif (str_starts_with($value, '60')) {
            $value = '+'.$value;
        }
        $pattern = str_starts_with($value, '+60') ? '/\A\+60[1-9][0-9]{7,9}\z/' : '/\A\+[1-9][0-9]{7,14}\z/';
        return preg_match($pattern, $value) ? $value : null;
    }
}
