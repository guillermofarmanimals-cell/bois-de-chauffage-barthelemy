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

    public function test_home_delivery_is_free_for_every_former_zone(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $group) {
            $this->assertEquals(0, Shipping::homeDeliveryFromBase(12.92, $group));
        }
    }

    public function test_delivery_is_free_for_a_sack_and_for_a_pallet(): void
    {
        $sack = [['qty' => 1, 'weightKg' => 12, 'shipQty1' => 12.92, 'forcePallet' => false]];
        $pallet = [['qty' => 21, 'weightKg' => 12, 'shipQty1' => 12.92, 'forcePallet' => false, 'palletMinQty' => 21]];
        foreach ([$sack, $pallet] as $lines) {
            foreach (['Madrid', 'Baleares', 'Castellon'] as $province) {
                $quote = Shipping::quote($lines, $province);
                $home = collect($quote['methods'])->firstWhere('code', 'home');
                $this->assertEquals(0, $home['amount']);
                $this->assertSame('Livraison gratuite en France, en 3 à 5 jours ouvrés', $home['title']);
            }
        }
    }

    public function test_weight_no_longer_changes_the_delivery_price(): void
    {
        $this->assertEquals(0, Shipping::castellonByKg(7));
        $this->assertEquals(0, Shipping::castellonByKg(12));
        $this->assertEquals(0, Shipping::castellonByKg(20));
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
