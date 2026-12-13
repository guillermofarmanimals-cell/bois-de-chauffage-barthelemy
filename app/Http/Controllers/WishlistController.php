<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartBag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __construct(private CartBag $cart) {}

    public function index(): View
    {
        $products = Product::query()
            ->with(['images', 'tiers', 'variants'])
            ->whereIn('slug', $this->cart->wishlist())
            ->get();

        return view('wishlist', ['products' => $products]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $data = $request->validate(['slug' => ['required', 'string']]);
        if (Product::query()->where('slug', $data['slug'])->exists()) {
            $this->cart->toggleWishlist($data['slug']);
        }

        return back();
    }
}
