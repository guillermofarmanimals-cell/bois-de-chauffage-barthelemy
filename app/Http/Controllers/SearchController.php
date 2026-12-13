<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $products = collect();
        if ($query !== '') {
            $like = '%'.$query.'%';
            $products = Product::query()
                ->with(['images', 'tiers', 'variants'])
                ->where(function ($builder) use ($like) {
                    $builder->where('name', 'like', $like)
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('name_es', 'like', $like);
                })
                ->orderBy('name')
                ->limit(48)
                ->get();
        }

        return view('search', [
            'query' => $query,
            'products' => $products,
        ]);
    }
}
