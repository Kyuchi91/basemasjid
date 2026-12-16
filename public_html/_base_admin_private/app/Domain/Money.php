<?php

namespace App\Domain;

final class Money
{
    public const PATTERN = '/^\d{1,8}(?:\.\d{1,2})?$/D';

    public static function sen(string $amount): int
    {
        [$ringgit, $cents] = array_pad(explode('.', $amount, 2), 2, '');
        return ((int) $ringgit) * 100 + (int) str_pad($cents, 2, '0');
    }

    public static function decimal(int $sen, bool $grouped = false): string
    {
        $absolute = abs($sen);
        $whole = (string) intdiv($absolute, 100);
        if ($grouped) {
            $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);
        }
        return ($sen < 0 ? '-' : '').$whole.'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
