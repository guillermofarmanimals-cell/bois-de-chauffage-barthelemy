<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ShippingSeeder::class,
            CatalogSeeder::class,
            ShopSeeder::class,
        ]);
    }
}
