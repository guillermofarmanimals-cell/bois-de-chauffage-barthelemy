<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'slug', 'source_slug', 'source_url', 'sku', 'name', 'name_es', 'price',
        'in_stock', 'weight_kg', 'short_html', 'description_html', 'meta_title',
        'meta_description', 'ship_qty1', 'force_pallet',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:4',
            'weight_kg' => 'decimal:2',
            'ship_qty1' => 'decimal:2',
            'in_stock' => 'boolean',
            'force_pallet' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(ProductTier::class)->orderBy('qty');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('position');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withPivot('position');
    }

    public function related(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_related', 'product_id', 'related_product_id')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function toPricingArray(): array
    {
        $this->loadMissing(['images', 'tiers', 'variants']);

        return [
            'slug' => $this->slug,
            'sku' => $this->sku,
            'name' => $this->name,
            'price' => (float) $this->price,
            'weightKg' => $this->weight_kg === null ? null : (float) $this->weight_kg,
            'images' => $this->images->map(fn (ProductImage $image) => [
                'src' => $image->src,
                'alt' => $image->alt,
            ])->all(),
            'variants' => $this->variants->map(fn (ProductVariant $variant) => [
                'id' => $variant->external_id,
                'sku' => $variant->sku,
                'attribute' => $variant->attribute,
                'label' => $variant->label,
                'price' => (float) $variant->price,
                'images' => $variant->images ?? [],
                'shipQty1' => $variant->ship_qty1 === null ? null : (float) $variant->ship_qty1,
                'forcePallet' => (bool) $variant->force_pallet,
            ])->all(),
            'tiers' => $this->tiers->map(fn (ProductTier $tier) => [
                'qty' => (int) $tier->qty,
                'unitPrice' => (float) $tier->unit_price,
                'savingsPercent' => (int) $tier->savings_percent,
            ])->all(),
            'shipQty1' => $this->ship_qty1 === null ? null : (float) $this->ship_qty1,
            'forcePallet' => (bool) $this->force_pallet,
        ];
    }
}
