<?php

namespace Tests\Unit;

use App\Domain\Money;
use App\Domain\Pricing;
use App\Domain\Shipping;
use PHPUnit\Framework\TestCase;

class PricingTest extends TestCase
{
    private function beech(): array
    {
        return [
            'slug' => 'hetre',
            'sku' => '8427108100388',
            'name' => 'Bois de hêtre en sac de 12 kg',
            'price' => 10.0672,
            'weightKg' => 12,
            'images' => [['src' => '/media/a.jpg']],
            'variants' => [],
            'tiers' => [
                ['qty' => 21, 'unitPrice' => 10.0672, 'savingsPercent' => 0],
                ['qty' => 40, 'unitPrice' => 8.6394, 'savingsPercent' => 14],
                ['qty' => 70, 'unitPrice' => 7.5383, 'savingsPercent' => 25],
            ],
            'shipQty1' => 12.92,
            'forcePallet' => false,
        ];
    }

    public function test_french_currency_format(): void
    {
        $formatted = Money::formatEUR(12.5);
        $this->assertMatchesRegularExpression('/12,50/', $formatted);
        $this->assertMatchesRegularExpression('/€/', $formatted);
    }

    public function test_vat_included_price_matches_the_spanish_store(): void
    {
        $this->assertEquals(8.32, Money::htFromTtc(10.0672));
    }

    public function test_pallet_tiers_keep_the_unit_price_until_the_next_break(): void
    {
        $beech = $this->beech();
        $this->assertEquals(10.0672, Pricing::unitPrice($beech, 1));
        $this->assertEquals(10.0672, Pricing::unitPrice($beech, 21));
        $this->assertEquals(8.6394, Pricing::unitPrice($beech, 40));
        $this->assertEquals(7.5383, Pricing::unitPrice($beech, 70));
    }

    public function test_home_delivery_zones_for_one_12kg_sack(): void
    {
        $this->assertEquals(12.92, Shipping::homeDeliveryFromBase(12.92, 'A'));
        $this->assertEquals(13.92, Shipping::homeDeliveryFromBase(12.92, 'B'));
        $this->assertEquals(14.92, Shipping::homeDeliveryFromBase(12.92, 'C'));
        $this->assertEquals(15.42, Shipping::homeDeliveryFromBase(12.92, 'D'));
        $this->assertEquals(16.42, Shipping::homeDeliveryFromBase(12.92, 'E'));
        $this->assertEquals(23.43, Shipping::homeDeliveryFromBase(12.92, 'F'));
    }

    public function test_a_palette_ships_free_on_the_peninsula_and_costs_50_on_the_balearics(): void
    {
        $lines = [['qty' => 21, 'weightKg' => 12, 'shipQty1' => 12.92, 'forcePallet' => false, 'palletMinQty' => 21]];
        $madrid = Shipping::quote($lines, 'Madrid');
        $islands = Shipping::quote($lines, 'Baleares');
        $home = fn (array $quote) => collect($quote['methods'])->firstWhere('code', 'home')['amount'];
        $this->assertEquals(0, $home($madrid));
        $this->assertEquals(50, $home($islands));
    }

    public function test_weight_brackets(): void
    {
        $this->assertEquals(12.41, Shipping::castellonByKg(7));
        $this->assertEquals(12.92, Shipping::castellonByKg(12));
        $this->assertEquals(15.92, Shipping::castellonByKg(20));
    }

    public function test_cart_total_for_one_sack_collected_at_the_warehouse(): void
    {
        $cart = Pricing::priceCart([$this->beech()], [['slug' => 'hetre', 'qty' => 1]], [
            'province' => 'Castellon',
            'shippingCode' => 'pickup',
            'coupon' => '',
        ]);
        $this->assertEquals(8.32, $cart['itemsHt']);
        $this->assertEquals(1.75, $cart['tax']);
        $this->assertEquals(10.07, $cart['total']);
    }

    public function test_welcome_coupon_takes_10_percent_off_the_goods(): void
    {
        $cart = Pricing::priceCart([$this->beech()], [['slug' => 'hetre', 'qty' => 1]], [
            'province' => 'Castellon',
            'shippingCode' => 'pickup',
            'coupon' => 'bienvenue10',
        ]);
        $this->assertEquals(0.83, $cart['discountHt']);
        $this->assertLessThan(10.07, $cart['total']);
    }
}
