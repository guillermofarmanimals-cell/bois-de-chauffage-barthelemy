<?php

namespace App\Services;

use App\Domain\Pricing;
use App\Domain\ShippingRates;
use App\Models\Coupon;
use App\Models\Product;

class Quoter
{
    public function price(array $lines, array $options = []): array
    {
        $slugs = collect($lines)->pluck('slug')->filter()->unique()->values();
        $products = Product::query()
            ->with(['images', 'tiers', 'variants'])
            ->whereIn('slug', $slugs)
            ->get()
            ->map(fn (Product $product) => $product->toPricingArray())
            ->all();

        $options['rates'] ??= ShippingRates::current();
        $options['couponLookup'] ??= function (string $code) {
            $coupon = Coupon::query()->where('code', $code)->where('active', true)->first();
            if (! $coupon) {
                return null;
            }

            return ['type' => $coupon->type, 'amount' => (float) $coupon->amount];
        };

        return Pricing::priceCart($products, $lines, $options);
    }
}
