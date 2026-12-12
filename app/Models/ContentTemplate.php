<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentTemplate extends Model
{
    protected $fillable = [
        'name',
        'description',
        'type',
        'content_json',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'content_json' => 'array',
        ];
    }
}
