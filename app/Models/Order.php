<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'number', 'user_id', 'email', 'firstname', 'lastname', 'company', 'street',
        'street2', 'city', 'postcode', 'province', 'country', 'phone', 'nif',
        'comment', 'newsletter', 'coupon_code', 'items_ht', 'discount_ht',
        'shipping_code', 'shipping_title', 'shipping_carrier', 'shipping_amount',
        'ship_ht', 'tax', 'total', 'payment_method', 'payment_mode', 'payment_reference',
        'bank_holder', 'bank_iban', 'bank_bic', 'status',
    ];

    protected function casts(): array
    {
        return [
            'newsletter' => 'boolean',
            'items_ht' => 'decimal:2',
            'discount_ht' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'ship_ht' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public static function nextNumber(): string
    {
        $max = (int) static::query()->pluck('number')->map(fn ($number) => (int) $number)->max();

        return (string) max(10001, $max + 1);
    }

    public static function statuses(): array
    {
        return [
            'en attente de paiement',
            'payée (démonstration)',
            'en attente du prestataire',
            'en cours',
            'expédiée',
            'annulée',
            'payée',
        ];
    }
}
