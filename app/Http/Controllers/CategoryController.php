<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(Request $request, Category $category): View
    {
        $category->load('parent');
        $children = $category->children()->withCount('products')->get();
        if ($children->isNotEmpty()) {
            $sidebar = $children;
        } else {
            $sidebar = Category::query()
                ->where('parent_id', $category->parent_id)
                ->withCount('products')
                ->orderBy('position')
                ->get();
        }

        $products = $category->products()->with(['images', 'tiers', 'variants']);
        match ($request->query('tri')) {
            'prix' => $products->reorder()->orderBy('price'),
            'prix-desc' => $products->reorder()->orderByDesc('price'),
            'nom' => $products->reorder()->orderBy('name'),
            default => null,
        };

        return view('category', [
            'category' => $category,
            'sidebar' => $sidebar,
            'products' => $products->get(),
            'sort' => $request->query('tri', ''),
        ]);
    }
}
