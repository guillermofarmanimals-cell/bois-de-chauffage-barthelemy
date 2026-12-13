<?php

namespace App\Domain;

use App\Models\Province;
use App\Models\ShippingSurcharge;
use App\Models\ShippingWeightRate;
use App\Models\ShippingZoneScale;
use Illuminate\Support\Facades\Schema;

class ShippingRates
{
    /**
     * Same figures as the Next.js store (lib/shipping.js), sampled from the
     * Magento checkout on 13 Dec 2026.
     *
     * @return array{
     *     provinces: array<int, array{name: string, group: string}>,
     *     brackets: array<int, array{max: float|null, amount: float}>,
     *     madrid: array<int, array{0: float, 1: float}>,
     *     baleares: array<int, array{0: float, 1: float}>,
     *     scale: array<string, float>
     * }
     */
    public static function defaults(): array
    {
        $provinces = [
            ['A Coruña', 'E'], ['Alava', 'D'], ['Albacete', 'B'], ['Alicante', 'B'],
            ['Almeria', 'D'], ['Asturias', 'D'], ['Avila', 'C'], ['Badajoz', 'E'],
            ['Baleares', 'F'], ['Barcelona', 'B'], ['Burgos', 'D'], ['Caceres', 'E'],
            ['Cadiz', 'E'], ['Cantabria', 'D'], ['Castellon', 'A'], ['Ciudad Real', 'C'],
            ['Cordoba', 'C'], ['Cuenca', 'C'], ['Girona', 'C'], ['Granada', 'D'],
            ['Guadalajara', 'C'], ['Guipuzcoa', 'D'], ['Huelva', 'E'], ['Huesca', 'C'],
            ['Jaen', 'C'], ['La Rioja', 'C'], ['Leon', 'D'], ['Lleida', 'C'],
            ['Lugo', 'E'], ['Madrid', 'C'], ['Malaga', 'D'], ['Murcia', 'B'],
            ['Navarra', 'C'], ['Ourense', 'E'], ['Palencia', 'D'], ['Pontevedra', 'E'],
            ['Salamanca', 'D'], ['Segovia', 'C'], ['Sevilla', 'D'], ['Soria', 'C'],
            ['Tarragona', 'B'], ['Teruel', 'C'], ['Toledo', 'C'], ['Valencia', 'A'],
            ['Valladolid', 'D'], ['Vizcaya', 'D'], ['Zamora', 'D'], ['Zaragoza', 'B'],
        ];

        return [
            'provinces' => array_map(fn (array $row) => ['name' => $row[0], 'group' => $row[1]], $provinces),
            'brackets' => [
                ['max' => 9, 'amount' => 12.41],
                ['max' => 14, 'amount' => 12.92],
                ['max' => 24, 'amount' => 15.92],
                ['max' => 36, 'amount' => 18.42],
                ['max' => 50, 'amount' => 18.92],
                ['max' => 75, 'amount' => 22.42],
                ['max' => 100, 'amount' => 23.0],
                ['max' => 125, 'amount' => 25.49],
                ['max' => 155, 'amount' => 30.5],
                ['max' => null, 'amount' => 37.99],
            ],
            'madrid' => [
                [12.41, 2], [12.92, 2], [15.92, 2], [18.42, 4], [18.92, 5],
                [22.42, 7.5], [23, 9], [25.49, 10.01], [30.5, 14], [37.99, 20.51],
            ],
            'baleares' => [
                [12.41, 10.2], [12.92, 10.51], [15.92, 8.5], [18.42, 14], [18.92, 16.5],
                [22.42, 24], [23, 29.01], [25.49, 35.51], [30.5, 43.08], [37.99, 60.01],
            ],
            'scale' => ['A' => 0.0, 'B' => 0.5, 'C' => 1.0, 'D' => 1.25, 'E' => 1.75],
        ];
    }

    public static function current(): array
    {
        if (! Schema::hasTable('provinces') || ! Province::query()->exists()) {
            return self::defaults();
        }

        return [
            'provinces' => Province::query()->orderBy('position')->get()
                ->map(fn (Province $province) => ['name' => $province->name, 'group' => $province->zone])
                ->all(),
            'brackets' => ShippingWeightRate::query()->orderBy('position')->get()
                ->map(fn (ShippingWeightRate $rate) => [
                    'max' => $rate->max_kg === null ? null : (float) $rate->max_kg,
                    'amount' => (float) $rate->amount,
                ])->all(),
            'madrid' => self::pairs('madrid'),
            'baleares' => self::pairs('baleares'),
            'scale' => ShippingZoneScale::query()->pluck('multiplier', 'zone')
                ->map(fn ($value) => (float) $value)
                ->all(),
        ];
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    private static function pairs(string $table): array
    {
        return ShippingSurcharge::query()->where('rate_table', $table)->orderBy('position')->get()
            ->map(fn (ShippingSurcharge $row) => [(float) $row->base_amount, (float) $row->extra])
            ->all();
    }
}
