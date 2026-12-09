<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (Category $category): void {
            if ((bool) setting('fast_checkout_enabled', false) && (bool) setting('fast_checkout_catalog_sync_enabled', true)) {
                \App\Jobs\PushFastCheckoutCatalogItem::dispatch('category', $category->id)->afterCommit();
            }
        });
    }

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'image',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'status',
        'sort_order',
        'show_on_homepage',
    ];

    protected function casts(): array
    {
        return [
            'show_on_homepage' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_category');
    }

    public function primaryProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_category')->wherePivot('is_primary', true);
    }

    public function faqs(): BelongsToMany
    {
        return $this->belongsToMany(Faq::class, 'faq_category');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    public function descendants(): array
    {
        $ids = [$this->id];
        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->descendants());
        }

        return $ids;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public static function uniqueSlugFromName(string $name, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::slug($name);
        if ($base === '') {
            $base = 'category';
        }

        $base = substr($base, 0, 240);
        $slug = $base;
        $suffix = 2;

        while (static::slugIsTaken($slug, $ignoreId)) {
            $slug = substr($base, 0, 230).'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public static function slugIsTaken(string $slug, ?int $ignoreId = null): bool
    {
        $query = static::where('slug', $slug);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
