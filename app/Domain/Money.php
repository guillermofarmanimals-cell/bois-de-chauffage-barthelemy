<?php

namespace App\Domain;

class Money
{
    public const VAT_RATE = 0.21;

    public static function round2(float $n): float
    {
        return round(($n + PHP_FLOAT_EPSILON) * 100) / 100;
    }

    public static function formatEUR(float $value): string
    {
        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter('fr_FR', \NumberFormatter::CURRENCY);
            $formatted = $formatter->formatCurrency($value, 'EUR');
            if (is_string($formatted)) {
                return $formatted;
            }
        }

        return number_format($value, 2, ',', "\u{202F}").' €';
    }

    public static function htFromTtc(float $ttc): float
    {
        return self::round2($ttc / (1 + self::VAT_RATE));
    }

    public static function ttcFromHt(float $ht): float
    {
        return self::round2($ht * (1 + self::VAT_RATE));
    }
}
