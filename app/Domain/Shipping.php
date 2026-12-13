<?php

namespace App\Domain;

class Shipping
{
    public static function castellonByKg(float $kg, ?array $rates = null): float
    {
        $rates ??= ShippingRates::defaults();
        $weight = (float) $kg;
        if ($weight <= 0) {
            return 0.0;
        }

        foreach ($rates['brackets'] as $bracket) {
            if ($bracket['max'] === null || $weight <= $bracket['max']) {
                return (float) $bracket['amount'];
            }
        }

        $last = $rates['brackets'][count($rates['brackets']) - 1] ?? null;

        return $last ? (float) $last['amount'] : 0.0;
    }

    public static function homeDeliveryFromBase(float $baseCastellon, string $group, ?array $rates = null): float
    {
        $rates ??= ShippingRates::defaults();
        $base = (float) $baseCastellon;
        if ($base <= 0) {
            return $group === 'F' ? 50.0 : 0.0;
        }
        if ($group === 'F') {
            return Money::round2($base + self::lookup($rates['baleares'], $base));
        }

        $extra = self::lookup($rates['madrid'], $base) * (float) ($rates['scale'][$group] ?? 1);

        return Money::round2($base + $extra);
    }

    public static function provinceGroup(string $name, ?array $rates = null): ?string
    {
        $rates ??= ShippingRates::defaults();
        foreach ($rates['provinces'] as $province) {
            if ($province['name'] === $name) {
                return $province['group'];
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array{methods: array<int, array<string, mixed>>, note: string}
     */
    public static function quote(array $lines, string $province, ?array $rates = null): array
    {
        $rates ??= ShippingRates::defaults();
        $pickup = [
            'code' => 'pickup',
            'carrier' => "Retrait à l'entrepôt",
            'title' => 'Entrepôt Tienda Biomasa à Vilafamés (Castellón)',
            'amount' => 0.0,
        ];
        $group = self::provinceGroup($province, $rates);
        if ($group === null) {
            return [
                'methods' => [$pickup],
                'note' => "La livraison à domicile n'est pas disponible pour cette destination.",
            ];
        }

        $paid = array_values(array_filter($lines, fn (array $line) => ! self::lineIsPallet($line)));
        if ($paid === []) {
            $base = 0.0;
        } elseif (count($paid) === 1 && (int) $paid[0]['qty'] === 1 && array_key_exists('shipQty1', $paid[0]) && $paid[0]['shipQty1'] !== null && $paid[0]['shipQty1'] !== '') {
            $base = (float) $paid[0]['shipQty1'];
        } else {
            $kg = 0.0;
            foreach ($paid as $line) {
                $kg += ((float) ($line['weightKg'] ?? 10)) * (int) ($line['qty'] ?? 1);
            }
            $base = self::castellonByKg($kg, $rates);
        }

        return [
            'methods' => [
                $pickup,
                [
                    'code' => 'home',
                    'carrier' => 'Livraison à domicile',
                    'title' => 'Livraison',
                    'amount' => self::homeDeliveryFromBase($base, $group, $rates),
                ],
            ],
            'note' => '',
        ];
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $table
     */
    private static function lookup(array $table, float $base): float
    {
        if ($base <= $table[0][0]) {
            return (float) $table[0][1];
        }

        $count = count($table);
        for ($i = 1; $i < $count; $i++) {
            [$x0, $y0] = $table[$i - 1];
            [$x1, $y1] = $table[$i];
            if ($base <= $x1) {
                $span = ($x1 - $x0) ?: 1;
                $t = ($base - $x0) / $span;

                return $y0 + ($y1 - $y0) * $t;
            }
        }

        return (float) $table[$count - 1][1];
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private static function lineIsPallet(array $line): bool
    {
        if (! empty($line['forcePallet'])) {
            return true;
        }

        return ! empty($line['palletMinQty']) && (int) $line['qty'] >= (int) $line['palletMinQty'];
    }
}
