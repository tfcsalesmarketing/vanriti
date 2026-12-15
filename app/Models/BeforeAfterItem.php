<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeforeAfterItem extends Model
{
    protected $fillable = [
        'category',
        'title',
        'before_image',
        'after_image',
        'product_image',
        'product_url',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}
