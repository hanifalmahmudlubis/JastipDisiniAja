<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * `role` dan `status` sengaja TIDAK fillable (CLAUDE.md §Keamanan).
 */
#[Fillable(['name', 'email', 'phone', 'password', 'bio', 'city_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'suspended_until' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'force_logout_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'role' => 'buyer',
        'status' => 'active',
    ];

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Penjual = role seller DAN profil sudah disetujui admin. */
    public function isSeller(): bool
    {
        return $this->role === UserRole::Seller
            && $this->sellerProfile?->verification_status === VerificationStatus::Approved;
    }

    /** Suspended yang masa berlakunya sudah lewat dianggap aktif. */
    public function isActive(): bool
    {
        return match ($this->status) {
            UserStatus::Active => true,
            UserStatus::Banned => false,
            UserStatus::Suspended => $this->suspended_until !== null && $this->suspended_until->isPast(),
        };
    }

    public function sellerProfile(): HasOne
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** Trip milik user sebagai penjual. */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'seller_id');
    }

    /** Order milik user sebagai pembeli. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function sellerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function pickupPoints(): HasMany
    {
        return $this->hasMany(PickupPoint::class, 'seller_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'seller_id');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'seller_id', 'follower_id');
    }

    public function subscribedCities(): BelongsToMany
    {
        return $this->belongsToMany(City::class, 'city_subscriptions');
    }

    public function bookmarkedTrips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class, 'bookmarks')->withPivot('closing_reminded_at');
    }

    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'blocks', 'blocker_id', 'blocked_id');
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'seller_id');
    }
}
