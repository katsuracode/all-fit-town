<?php

namespace App\Models;

use App\Enums\ProductCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['brand_id', 'category', 'name', 'slug', 'description', 'price', 'image_path', 'fitness_types', 'model_info', 'is_published'])]

class Product extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {

        return [
            'category' => ProductCategory::class,
            'fitness_types' => 'array',
            'model_info' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function skus(): HasMany
    {
        return $this->hasMany(ProductSku::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $keyword = trim((string) ($filters['keyword'] ?? ''));

        return $query
            ->when($keyword !== '', function (Builder $q) use ($keyword) {
                $q->where(function (Builder $sub) use ($keyword) {
                    $sub->whereLike('name', "%{$keyword}%", caseSensitive: false)
                        ->orWhereLike('description', "%{$keyword}%", caseSensitive: false)
                        ->orWhereHas('brand', fn (Builder $bq) => $bq->whereLike('name', "%{$keyword}%", caseSensitive: false));
                });
            })
            ->when($filters['brand'] ?? null, function (Builder $q, string $brandSlug) {
                $q->whereHas('brand', fn (Builder $bq) => $bq->where('slug', $brandSlug));
            })
            ->when($filters['category'] ?? null, function (Builder $q, string $category) {
                $q->where('category', $category);
            })
            ->when($filters['fitness_type'] ?? null, function (Builder $q, string $type) {
                $q->whereJsonContains('fitness_types', $type);
            });
    }
}
