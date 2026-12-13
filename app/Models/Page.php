<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['slug', 'source_slug', 'title', 'html', 'meta_title', 'meta_description'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
