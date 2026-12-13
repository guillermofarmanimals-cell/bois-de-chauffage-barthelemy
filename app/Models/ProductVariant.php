<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id', 'external_id', 'sku', 'attribute', 'label', 'price',
        'images', 'ship_qty1', 'force_pallet', 'position',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:4',
            'images' => 'array',
            'ship_qty1' => 'decimal:2',
            'force_pallet' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
