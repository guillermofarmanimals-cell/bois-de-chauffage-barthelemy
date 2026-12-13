<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->with('parent')->withCount('products')->orderBy('position')->get(),
        ]);
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'parents' => Category::query()->where('id', '!=', $category->id)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'menu' => ['required', 'string', 'max:80'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'banner' => ['nullable', 'string', 'max:255'],
            'description_html' => ['nullable', 'string'],
        ]);
        if ((int) ($data['parent_id'] ?? 0) === $category->id) {
            $data['parent_id'] = null;
        }
        $category->update($data);

        return redirect()->route('admin.categories.edit', $category)->with('status', 'Catégorie enregistrée.');
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category,
            'parents' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'menu' => ['nullable', 'string', 'max:80'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        $category = Category::query()->create([
            'name' => $data['name'],
            'menu' => $data['menu'] ?: $data['name'],
            'slug' => $this->uniqueSlug(Str::slug($data['name'])),
            'parent_id' => $data['parent_id'] ?? null,
            'position' => (int) Category::query()->max('position') + 1,
        ]);

        return redirect()->route('admin.categories.edit', $category)->with('status', 'Catégorie créée.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->withErrors(['category' => 'Retirez d\'abord les produits et les sous-catégories.']);
        }
        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', 'Catégorie supprimée.');
    }

    private function uniqueSlug(string $slug): string
    {
        $base = $slug !== '' ? $slug : 'categorie';
        $candidate = $base;
        $i = 2;
        while (Category::query()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }
}
