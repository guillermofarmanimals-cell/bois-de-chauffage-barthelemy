<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CartBag;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareStorefront
{
    public function __construct(private CartBag $cart) {}

    public function handle(Request $request, Closure $next): Response
    {
        $preview = [];
        $lines = $this->cart->lines();
        if ($lines !== []) {
            $products = Product::query()->with('images')->whereIn('slug', collect($lines)->pluck('slug'))->get()->keyBy('slug');
            foreach ($lines as $line) {
                $product = $products->get($line['slug']);
                if (! $product) {
                    continue;
                }
                $preview[] = [
                    'slug' => $line['slug'],
                    'variant_id' => $line['variant_id'] ?? null,
                    'qty' => $line['qty'],
                    'name' => $product->name,
                    'image' => $product->images->first()->src ?? null,
                    'price' => $product->price,
                ];
            }
        }

        View::share([
            'store' => Setting::store(),
            'navCategories' => Category::query()
                ->select(['id', 'slug', 'name', 'menu', 'parent_id', 'banner', 'position'])
                ->with(['children' => fn ($query) => $query->select(['id', 'slug', 'name', 'menu', 'parent_id', 'position'])->orderBy('position')])
                ->whereNull('parent_id')
                ->orderBy('position')
                ->get(),
            'infoPages' => Page::query()->get(['id', 'slug', 'title'])->keyBy('slug'),
            'cartCount' => $this->cart->count(),
            'cartPreview' => $preview,
            'wishlistSlugs' => $this->cart->wishlist(),
            'compareSlugs' => $this->cart->compare(),
        ]);

        return $next($request);
    }
}
