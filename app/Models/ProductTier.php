<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductTier extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'qty', 'unit_price', 'savings_percent'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:4'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
