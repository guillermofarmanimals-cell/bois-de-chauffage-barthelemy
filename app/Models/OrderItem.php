<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id', 'product_id', 'slug', 'sku', 'name', 'qty',
        'unit_price', 'line_ttc', 'variant_id', 'variant_label',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:4',
            'line_ttc' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
