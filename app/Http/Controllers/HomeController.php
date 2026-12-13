<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $ids = DB::table('home_products')->orderBy('position')->pluck('product_id');
        $featured = Product::query()
            ->with(['images', 'tiers', 'variants'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Product $product) => $ids->search($product->id))
            ->values();

        return view('home', [
            'featured' => $featured,
            'roots' => Category::query()->whereNull('parent_id')->orderBy('position')->get(),
            'reviews' => Review::query()->orderBy('position')->get(),
            'posts' => Post::query()->orderBy('position')->limit(3)->get(),
        ]);
    }
}
