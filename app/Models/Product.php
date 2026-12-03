<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * `status`, `sold_count`, `trip_id` tidak fillable.
 */
#[Fillable(['category_id', 'name', 'description', 'estimated_price', 'jastip_fee', 'quota', 'weight_gram', 'variants', 'note'])]
class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'estimated_price' => 'integer',
            'jastip_fee' => 'integer',
            'quota' => 'integer',
            'sold_count' => 'integer',
            'weight_gram' => 'integer',
            'is_custom' => 'boolean',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort');
    }

    /** Produk aktif yang bukan pesanan khusus — tampil di katalog publik. */
    public function scopeVisibleToPublic(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active)->where('is_custom', false);
    }

    public function remainingQuota(): int
    {
        return max(0, $this->quota - $this->sold_count);
    }

    /** @return list<string> */
    public function variantOptions(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->variants))));
    }
}
