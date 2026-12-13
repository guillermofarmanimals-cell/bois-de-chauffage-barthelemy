<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('legacy/data/catalog.json');
        if (! is_file($path)) {
            throw new RuntimeException('Catalogue introuvable : '.$path);
        }

        $catalog = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        Setting::putValue('store', $catalog['store']);

        $categoryIds = [];
        foreach ($catalog['categories'] as $position => $row) {
            $category = Category::query()->create([
                'slug' => $row['slug'],
                'source_slug' => $row['sourceSlug'] ?? null,
                'name' => $row['name'],
                'menu' => $row['menu'] ?? $row['name'],
                'banner' => $row['banner'] ?? null,
                'description_html' => $row['descriptionHtml'] ?? null,
                'meta_title' => $row['metaTitle'] ?? null,
                'meta_description' => $row['metaDescription'] ?? null,
                'position' => $position,
            ]);
            $categoryIds[$row['slug']] = $category->id;
        }

        foreach ($catalog['categories'] as $row) {
            if (! empty($row['parent']) && isset($categoryIds[$row['parent']])) {
                Category::query()->where('slug', $row['slug'])->update([
                    'parent_id' => $categoryIds[$row['parent']],
                ]);
            }
        }

        $productIds = [];
        foreach ($catalog['products'] as $row) {
            $product = Product::query()->create([
                'slug' => $row['slug'],
                'source_slug' => $row['sourceSlug'] ?? null,
                'source_url' => $row['sourceUrl'] ?? null,
                'sku' => $row['sku'] ?? null,
                'name' => $row['name'],
                'name_es' => $row['nameEs'] ?? null,
                'price' => $row['price'] ?? 0,
                'in_stock' => (bool) ($row['inStock'] ?? true),
                'weight_kg' => $row['weightKg'] ?? null,
                'short_html' => $row['shortHtml'] ?? null,
                'description_html' => $row['descriptionHtml'] ?? null,
                'meta_title' => $row['metaTitle'] ?? null,
                'meta_description' => $row['metaDescription'] ?? null,
                'ship_qty1' => array_key_exists('shipQty1', $row) ? $row['shipQty1'] : null,
                'force_pallet' => (bool) ($row['forcePallet'] ?? false),
            ]);
            $productIds[$row['slug']] = $product->id;

            foreach ($row['images'] ?? [] as $position => $image) {
                $src = is_array($image) ? ($image['src'] ?? '') : (string) $image;
                if ($src === '') {
                    continue;
                }
                $product->images()->create([
                    'src' => $src,
                    'alt' => is_array($image) ? ($image['alt'] ?? $row['name']) : $row['name'],
                    'position' => $position,
                ]);
            }

            foreach ($row['tiers'] ?? [] as $tier) {
                $product->tiers()->create([
                    'qty' => $tier['qty'],
                    'unit_price' => $tier['unitPrice'],
                    'savings_percent' => $tier['savingsPercent'] ?? 0,
                ]);
            }

            foreach ($row['variants'] ?? [] as $position => $variant) {
                $product->variants()->create([
                    'external_id' => (string) $variant['id'],
                    'sku' => $variant['sku'] ?? null,
                    'attribute' => $variant['attribute'] ?? null,
                    'label' => $variant['label'],
                    'price' => $variant['price'],
                    'images' => $variant['images'] ?? [],
                    'ship_qty1' => array_key_exists('shipQty1', $variant) ? $variant['shipQty1'] : null,
                    'force_pallet' => (bool) ($variant['forcePallet'] ?? false),
                    'position' => $position,
                ]);
            }

            foreach ($row['attributes'] ?? [] as $position => $attribute) {
                $product->attributes()->create([
                    'label' => $attribute['label'],
                    'value' => $attribute['value'] ?? '',
                    'position' => $position,
                ]);
            }
        }

        foreach ($catalog['categories'] as $row) {
            $categoryId = $categoryIds[$row['slug']] ?? null;
            if (! $categoryId) {
                continue;
            }
            foreach ($row['productSlugs'] ?? [] as $position => $slug) {
                $productId = $productIds[$slug] ?? null;
                if (! $productId) {
                    continue;
                }
                DB::table('category_product')->insertOrIgnore([
                    'category_id' => $categoryId,
                    'product_id' => $productId,
                    'position' => $position,
                ]);
            }
        }

        foreach ($catalog['products'] as $row) {
            $productId = $productIds[$row['slug']] ?? null;
            if (! $productId) {
                continue;
            }
            foreach ($row['relatedSlugs'] ?? [] as $position => $slug) {
                $relatedId = $productIds[$slug] ?? null;
                if (! $relatedId || $relatedId === $productId) {
                    continue;
                }
                DB::table('product_related')->insertOrIgnore([
                    'product_id' => $productId,
                    'related_product_id' => $relatedId,
                    'position' => $position,
                ]);
            }
        }

        foreach ($catalog['homeProductSlugs'] ?? [] as $position => $slug) {
            $productId = $productIds[$slug] ?? null;
            if ($productId) {
                DB::table('home_products')->insert([
                    'product_id' => $productId,
                    'position' => $position,
                ]);
            }
        }

        foreach ($catalog['reviews'] ?? [] as $position => $review) {
            Review::query()->create([
                'author' => $review['author'],
                'text' => $review['text'],
                'position' => $position,
            ]);
        }

        foreach ($catalog['pages'] ?? [] as $row) {
            Page::query()->create([
                'slug' => $row['slug'],
                'source_slug' => $row['sourceSlug'] ?? null,
                'title' => $row['title'],
                'html' => $row['html'] ?? '',
                'meta_title' => $row['metaTitle'] ?? null,
                'meta_description' => $row['metaDescription'] ?? null,
            ]);
        }

        foreach ($catalog['posts'] ?? [] as $position => $row) {
            Post::query()->create([
                'slug' => $row['slug'],
                'source_slug' => $row['sourceSlug'] ?? null,
                'title' => $row['title'],
                'date_label' => $row['date'] ?? null,
                'image' => $row['image'] ?? null,
                'tags' => $row['tags'] ?? [],
                'html' => $row['html'] ?? '',
                'meta_title' => $row['metaTitle'] ?? null,
                'meta_description' => $row['metaDescription'] ?? null,
                'position' => $position,
            ]);
        }
    }
}
