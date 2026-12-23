<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function cents(string|int $value): int
    {
        $value = (string) $value;
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value)) {
            throw new InvalidArgumentException('Некорректная денежная сумма.');
        }
        $parts = explode('.', $value);
        return ((int) $parts[0]) * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }
    public static function decimal(int $value): string
    {
        return intdiv($value, 100).'.'.str_pad((string) ($value % 100), 2, '0', STR_PAD_LEFT);
    }
    public static function display(int $value): string
    {
        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', (string) intdiv($value, 100)).','.str_pad((string) ($value % 100), 2, '0', STR_PAD_LEFT).' ₽';
    }
}
