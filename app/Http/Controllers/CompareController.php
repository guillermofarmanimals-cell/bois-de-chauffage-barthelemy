<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartBag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function __construct(private CartBag $cart) {}

    public function index(): View
    {
        $slugs = $this->cart->compare();
        $products = Product::query()->with(['images', 'attributes'])->whereIn('slug', $slugs)->get()
            ->sortBy(fn (Product $product) => array_search($product->slug, $slugs, true))
            ->values();

        return view('compare', ['products' => $products]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $data = $request->validate(['slug' => ['required', 'string']]);
        if (Product::query()->where('slug', $data['slug'])->exists()) {
            $this->cart->toggleCompare($data['slug']);
        }

        return back();
    }
}
