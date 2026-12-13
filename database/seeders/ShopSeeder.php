<?php

namespace Database\Seeders;

use App\Domain\Pricing;
use App\Domain\ShippingRates;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        $demo = User::query()->create([
            'name' => 'Client démo',
            'email' => 'demo@boutique-biomasse.fr',
            'password' => 'demo1234',
            'is_admin' => false,
        ]);

        User::query()->create([
            'name' => 'Administrateur',
            'email' => 'admin@boutique-biomasse.fr',
            'password' => 'admin1234',
            'is_admin' => true,
        ]);

        Coupon::query()->create([
            'code' => 'BIENVENUE10',
            'type' => 'percent',
            'amount' => 10,
            'active' => true,
            'description' => '−10 % sur les articles (hors livraison), code de démonstration.',
        ]);

        $product = Product::query()->where('slug', 'bois-de-hetre-en-sac-de-12-kg')->first();
        if (! $product) {
            return;
        }

        $priced = Pricing::priceCart(
            [$product->toPricingArray()],
            [['slug' => $product->slug, 'qty' => 1]],
            [
                'province' => 'Madrid',
                'shippingCode' => 'home',
                'coupon' => '',
                'rates' => ShippingRates::current(),
            ],
        );

        $order = Order::query()->create([
            'number' => '10001',
            'user_id' => $demo->id,
            'email' => $demo->email,
            'firstname' => 'Client',
            'lastname' => 'Démo',
            'street' => 'Calle de Alcalá 1',
            'city' => 'Madrid',
            'postcode' => '28014',
            'province' => 'Madrid',
            'phone' => '600112233',
            'shipping_code' => $priced['shipping']['code'],
            'shipping_title' => $priced['shipping']['title'],
            'shipping_carrier' => $priced['shipping']['carrier'],
            'shipping_amount' => $priced['shipping']['amount'],
            'items_ht' => $priced['itemsHt'],
            'discount_ht' => $priced['discountHt'],
            'ship_ht' => $priced['shipHt'],
            'tax' => $priced['tax'],
            'total' => $priced['total'],
            'payment_method' => 'card',
            'payment_mode' => 'demo',
            'status' => 'payée (démonstration)',
        ]);

        foreach ($priced['lines'] as $line) {
            $order->items()->create([
                'product_id' => $product->id,
                'slug' => $line['slug'],
                'sku' => $line['sku'],
                'name' => $line['name'],
                'qty' => $line['qty'],
                'unit_price' => $line['unitPrice'],
                'line_ttc' => $line['lineTtc'],
                'variant_id' => $line['variantId'],
                'variant_label' => $line['variantLabel'],
            ]);
        }
    }
}
