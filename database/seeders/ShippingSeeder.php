<?php

namespace Database\Seeders;

use App\Domain\ShippingRates;
use App\Models\Province;
use App\Models\ShippingSurcharge;
use App\Models\ShippingWeightRate;
use App\Models\ShippingZoneScale;
use Illuminate\Database\Seeder;

class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        $rates = ShippingRates::defaults();

        foreach ($rates['provinces'] as $position => $province) {
            Province::query()->create([
                'name' => $province['name'],
                'zone' => $province['group'],
                'position' => $position,
            ]);
        }

        foreach ($rates['brackets'] as $position => $bracket) {
            ShippingWeightRate::query()->create([
                'max_kg' => $bracket['max'],
                'amount' => $bracket['amount'],
                'position' => $position,
            ]);
        }

        foreach (['madrid' => $rates['madrid'], 'baleares' => $rates['baleares']] as $table => $rows) {
            foreach ($rows as $position => $pair) {
                ShippingSurcharge::query()->create([
                    'rate_table' => $table,
                    'base_amount' => $pair[0],
                    'extra' => $pair[1],
                    'position' => $position,
                ]);
            }
        }

        foreach ($rates['scale'] as $zone => $multiplier) {
            ShippingZoneScale::query()->create([
                'zone' => $zone,
                'multiplier' => $multiplier,
            ]);
        }
    }
}
