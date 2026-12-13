<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'slug', 'source_slug', 'title', 'date_label', 'image', 'tags',
        'html', 'meta_title', 'meta_description', 'position',
    ];

    protected function casts(): array
    {
        return ['tags' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
