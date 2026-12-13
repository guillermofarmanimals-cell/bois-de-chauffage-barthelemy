<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;

class CartBag
{
    public function lines(): array
    {
        return array_values(session('cart', []));
    }

    public function count(): int
    {
        return array_reduce($this->lines(), fn (int $sum, array $line) => $sum + (int) $line['qty'], 0);
    }

    public function add(string $slug, ?string $variantId, int $qty): void
    {
        $qty = max(1, min(999, $qty));
        $variantId = $variantId !== null && $variantId !== '' ? $variantId : null;
        $lines = $this->lines();
        foreach ($lines as $index => $line) {
            $same = $line['slug'] === $slug && ($line['variant_id'] ?? null) === $variantId;
            if ($same) {
                $lines[$index]['qty'] = min(999, (int) $line['qty'] + $qty);
                session(['cart' => $lines]);

                return;
            }
        }
        $lines[] = ['slug' => $slug, 'variant_id' => $variantId, 'qty' => $qty];
        session(['cart' => $lines]);
    }

    public function setQty(string $slug, ?string $variantId, int $qty): void
    {
        $variantId = $variantId !== null && $variantId !== '' ? $variantId : null;
        $lines = [];
        foreach ($this->lines() as $line) {
            $same = $line['slug'] === $slug && ($line['variant_id'] ?? null) === $variantId;
            if ($same) {
                if ($qty > 0) {
                    $line['qty'] = min(999, $qty);
                    $lines[] = $line;
                }

                continue;
            }
            $lines[] = $line;
        }
        session(['cart' => $lines]);
    }

    public function remove(string $slug, ?string $variantId): void
    {
        $this->setQty($slug, $variantId, 0);
    }

    public function clear(): void
    {
        session(['cart' => []]);
    }

    public function wishlist(): array
    {
        return array_values(session('wishlist', []));
    }

    public function toggleWishlist(string $slug): void
    {
        $items = $this->wishlist();
        if (in_array($slug, $items, true)) {
            $items = array_values(array_filter($items, fn (string $item) => $item !== $slug));
            $this->forgetWishlistRow($slug);
        } else {
            $items[] = $slug;
            $this->storeWishlistRow($slug);
        }
        session(['wishlist' => $items]);
    }

    public function compare(): array
    {
        return array_values(session('compare', []));
    }

    public function toggleCompare(string $slug): void
    {
        $items = $this->compare();
        if (in_array($slug, $items, true)) {
            $items = array_values(array_filter($items, fn (string $item) => $item !== $slug));
        } elseif (count($items) < 4) {
            $items[] = $slug;
        }
        session(['compare' => $items]);
    }

    public function hydrateWishlist(User $user): void
    {
        $stored = $user->wishlistProducts()->pluck('slug')->all();
        $merged = array_values(array_unique([...$this->wishlist(), ...$stored]));
        session(['wishlist' => $merged]);
        foreach ($merged as $slug) {
            $this->storeWishlistRow($slug, $user);
        }
    }

    private function storeWishlistRow(string $slug, ?User $user = null): void
    {
        $user ??= auth()->user();
        if (! $user) {
            return;
        }
        $product = Product::query()->where('slug', $slug)->first();
        if ($product) {
            Wishlist::query()->firstOrCreate([
                'user_id' => $user->id,
                'product_id' => $product->id,
            ]);
        }
    }

    private function forgetWishlistRow(string $slug): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }
        $product = Product::query()->where('slug', $slug)->first();
        if ($product) {
            Wishlist::query()->where('user_id', $user->id)->where('product_id', $product->id)->delete();
        }
    }
}
