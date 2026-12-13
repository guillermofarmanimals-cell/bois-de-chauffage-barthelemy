<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingZoneScale extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'zone';

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['zone', 'multiplier'];
}
