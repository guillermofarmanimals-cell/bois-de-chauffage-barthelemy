<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingSurcharge extends Model
{
    public $timestamps = false;

    protected $fillable = ['rate_table', 'base_amount', 'extra', 'position'];
}
