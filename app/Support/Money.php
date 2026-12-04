<?php

namespace App\Support;

class Money
{
    public static function format(float|string|int|null $amount): string
    {
        return '$'.number_format((float) $amount, 0, ',', '.');
    }

    public static function formatPrecise(float|string|int|null $amount): string
    {
        return '$'.number_format((float) $amount, 2, ',', '.');
    }
}
