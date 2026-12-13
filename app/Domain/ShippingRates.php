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
     * Address provinces stay for the checkout form. Delivery amounts are 0.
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
                ['max' => 9, 'amount' => 0.0],
                ['max' => 14, 'amount' => 0.0],
                ['max' => 24, 'amount' => 0.0],
                ['max' => 36, 'amount' => 0.0],
                ['max' => 50, 'amount' => 0.0],
                ['max' => 75, 'amount' => 0.0],
                ['max' => 100, 'amount' => 0.0],
                ['max' => 125, 'amount' => 0.0],
                ['max' => 155, 'amount' => 0.0],
                ['max' => null, 'amount' => 0.0],
            ],
            'madrid' => [
                [12.41, 0], [12.92, 0], [15.92, 0], [18.42, 0], [18.92, 0],
                [22.42, 0], [23, 0], [25.49, 0], [30.5, 0], [37.99, 0],
            ],
            'baleares' => [
                [12.41, 0], [12.92, 0], [15.92, 0], [18.42, 0], [18.92, 0],
                [22.42, 0], [23, 0], [25.49, 0], [30.5, 0], [37.99, 0],
            ],
            'scale' => ['A' => 0.0, 'B' => 0.0, 'C' => 0.0, 'D' => 0.0, 'E' => 0.0],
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
