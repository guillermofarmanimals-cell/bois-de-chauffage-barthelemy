<?php

namespace App\Domain;

use InvalidArgumentException;

class Pricing
{
    public static function palletMinQty(array $product): ?int
    {
        $tiers = $product['tiers'] ?? [];
        if ($tiers === []) {
            return null;
        }

        return (int) min(array_map(fn (array $tier) => (int) $tier['qty'], $tiers));
    }

    public static function unitPrice(array $product, int|float $qty, string|int|null $variantId = null): float
    {
        if ($variantId !== null && $variantId !== '') {
            $variant = self::findVariant($product, $variantId);
            if ($variant === null) {
                throw new InvalidArgumentException('Variante inconnue');
            }

            return (float) $variant['price'];
        }

        $price = (float) $product['price'];
        $tiers = $product['tiers'] ?? [];
        usort($tiers, fn (array $a, array $b) => $a['qty'] <=> $b['qty']);
        foreach ($tiers as $tier) {
            if ((float) $qty >= (float) $tier['qty']) {
                $price = (float) $tier['unitPrice'];
            }
        }

        return $price;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function resolveLine(array $product, array $input): array
    {
        $qty = max(1, min(999, (int) round((float) ($input['qty'] ?? 1))));
        $variantId = $input['variantId'] ?? $input['variant_id'] ?? null;
        if ($variantId === '') {
            $variantId = null;
        }
        $variant = $variantId !== null ? self::findVariant($product, $variantId) : null;
        if ($variantId !== null && $variant === null) {
            throw new InvalidArgumentException('Choisissez une variante');
        }
        if (($product['variants'] ?? []) !== [] && $variant === null) {
            throw new InvalidArgumentException('Choisissez une option');
        }

        $unit = self::unitPrice($product, $qty, $variant['id'] ?? null);
        $forcePallet = (bool) ($variant['forcePallet'] ?? $product['forcePallet'] ?? false);
        $shipQty1 = $variant['shipQty1'] ?? $product['shipQty1'] ?? null;
        $image = $variant['image'] ?? ($product['images'][0]['src'] ?? ($product['images'][0] ?? ''));

        return [
            'slug' => $product['slug'],
            'sku' => $variant['sku'] ?? $product['sku'],
            'name' => $variant ? $product['name'].' — '.$variant['label'] : $product['name'],
            'image' => is_string($image) ? $image : '',
            'qty' => $qty,
            'unitPrice' => $unit,
            'lineTtc' => Money::round2($unit * $qty),
            'weightKg' => $product['weightKg'] ?? null,
            'shipQty1' => $shipQty1 === null || $shipQty1 === '' ? null : (float) $shipQty1,
            'forcePallet' => $forcePallet,
            'palletMinQty' => $forcePallet ? 1 : self::palletMinQty($product),
            'variantId' => $variant['id'] ?? null,
            'variantLabel' => $variant['label'] ?? null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $products
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public static function priceCart(array $products, array $lines, array $options = []): array
    {
        $resolved = [];
        foreach ($lines as $line) {
            $product = null;
            foreach ($products as $candidate) {
                if ($candidate['slug'] === ($line['slug'] ?? null)) {
                    $product = $candidate;
                    break;
                }
            }
            if ($product === null) {
                throw new InvalidArgumentException('Produit introuvable : '.($line['slug'] ?? ''));
            }
            $resolved[] = self::resolveLine($product, $line);
        }

        $itemsTtc = Money::round2(array_reduce($resolved, fn (float $sum, array $line) => $sum + $line['lineTtc'], 0.0));
        $itemsHt = Money::htFromTtc($itemsTtc);
        $code = strtoupper(trim((string) ($options['coupon'] ?? '')));
        $discountHt = 0.0;
        $couponApplied = null;
        if ($code !== '') {
            $lookup = $options['couponLookup'] ?? fn (string $candidate) => $candidate === 'BIENVENUE10'
                ? ['type' => 'percent', 'amount' => 10.0]
                : null;
            $coupon = $lookup($code);
            if ($coupon === null) {
                throw new InvalidArgumentException('Code promo inconnu');
            }
            if (($coupon['type'] ?? 'percent') === 'percent') {
                $discountHt = Money::round2($itemsHt * ((float) $coupon['amount'] / 100));
            } else {
                $discountHt = Money::round2(min($itemsHt, (float) $coupon['amount']));
            }
            $couponApplied = $code;
        }

        $netHt = Money::round2($itemsHt - $discountHt);
        $rates = $options['rates'] ?? null;
        $quote = Shipping::quote($resolved, (string) ($options['province'] ?? 'Castellon'), $rates);
        $shippingCode = $options['shippingCode'] ?? $options['shipping'] ?? null;
        $method = $quote['methods'][0];
        foreach ($quote['methods'] as $candidate) {
            if ($candidate['code'] === $shippingCode) {
                $method = $candidate;
                break;
            }
        }
        $shipTtc = (float) $method['amount'];
        $shipHt = Money::htFromTtc($shipTtc);
        $tax = Money::round2(($netHt + $shipHt) * Money::VAT_RATE);
        $total = Money::round2($netHt + $shipHt + $tax);

        return [
            'lines' => $resolved,
            'itemsTtc' => $itemsTtc,
            'itemsHt' => $itemsHt,
            'discountHt' => $discountHt,
            'coupon' => $couponApplied,
            'netHt' => $netHt,
            'shipping' => $method,
            'methods' => $quote['methods'],
            'shippingNote' => $quote['note'] ?? '',
            'shipHt' => $shipHt,
            'tax' => $tax,
            'total' => $total,
        ];
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>|null
     */
    private static function findVariant(array $product, string|int $variantId): ?array
    {
        foreach ($product['variants'] ?? [] as $variant) {
            if ((string) $variant['id'] === (string) $variantId) {
                return $variant;
            }
        }

        return null;
    }
}
