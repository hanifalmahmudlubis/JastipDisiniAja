<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * `status`, `seller_id` tidak fillable — diatur TripService.
 */
#[Fillable([
    'title', 'origin_city_id', 'destination_city_id', 'depart_date', 'return_date', 'close_order_at',
    'estimated_arrival_date', 'quota_orders', 'quota_weight_gram', 'shipping_methods', 'fee_policy',
    'description', 'cover_path',
])]
class Trip extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => TripStatus::class,
            'status_before_hidden' => TripStatus::class,
            'depart_date' => 'date',
            'return_date' => 'date',
            'estimated_arrival_date' => 'date',
            'close_order_at' => 'datetime',
            'published_at' => 'datetime',
            'shipping_methods' => 'array',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function originCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'origin_city_id');
    }

    public function destinationCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'destination_city_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Gambar galeri penjual yang dikaitkan ke jastip ini (terbaru dulu). */
    public function galleryImages(): HasMany
    {
        return $this->hasMany(GalleryImage::class)->latest('id');
    }

    public function pickupPoints(): BelongsToMany
    {
        return $this->belongsToMany(PickupPoint::class, 'trip_pickup_points');
    }

    /** Status trip yang boleh tampil di katalog publik (desain §5.7). */
    public const PUBLIC_STATUSES = [
        TripStatus::Open, TripStatus::Closed, TripStatus::Shopping, TripStatus::Delivering, TripStatus::Finished,
    ];

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', self::PUBLIC_STATUSES);
    }

    /** Eager load standar untuk kartu trip (hindari N+1). */
    public function scopeWithCardData(Builder $query): Builder
    {
        return $query->with(['originCity:id,name', 'destinationCity:id,name', 'seller:id,name,role', 'seller.sellerProfile', 'galleryImages'])
            ->withCount([
                'products' => fn (Builder $q) => $q->visibleToPublic(),
                'orders as active_orders_count' => fn (Builder $q) => $q->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Refunded]),
            ]);
    }

    public function isOpenForOrders(): bool
    {
        return $this->status === TripStatus::Open && $this->close_order_at->isFuture();
    }
}
