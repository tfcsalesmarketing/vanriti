<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductContentVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'content_json',
        'version_number',
        'status',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'content_json' => 'array',
            'version_number' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
