<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductContent extends Model
{
    protected $fillable = [
        'product_id',
        'layout_mode',
        'draft_json',
        'published_json',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'draft_json' => 'array',
            'published_json' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
