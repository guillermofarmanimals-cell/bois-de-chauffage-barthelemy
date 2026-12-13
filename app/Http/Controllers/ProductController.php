<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        $product->load(['images', 'tiers', 'variants', 'attributes', 'categories.parent', 'related.images', 'related.tiers', 'related.variants']);
        $category = $product->categories->first(fn ($item) => $item->parent_id) ?? $product->categories->first();

        return view('product', [
            'product' => $product,
            'category' => $category,
            'parent' => $category?->parent,
        ]);
    }
}
