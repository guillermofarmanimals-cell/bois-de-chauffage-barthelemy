<?php

namespace App\Domain;

class Shipping
{
    public static function castellonByKg(float $kg, ?array $rates = null): float
    {
        return 0.0;
    }

    public static function homeDeliveryFromBase(float $baseCastellon, string $group, ?array $rates = null): float
    {
        return 0.0;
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
        return [
            'methods' => [
                [
                    'code' => 'pickup',
                    'carrier' => "Retrait à l'entrepôt",
                    'title' => 'Entrepôt Tienda Biomasa à SAINT-JUERY (France)',
                    'amount' => 0.0,
                ],
                [
                    'code' => 'home',
                    'carrier' => 'Livraison à domicile',
                    'title' => 'Livraison gratuite en France, en 3 à 5 jours ouvrés',
                    'amount' => 0.0,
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
