<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingWeightRate extends Model
{
    public $timestamps = false;

    protected $fillable = ['max_kg', 'amount', 'position'];
}
