<?php

namespace App\Models;

use App\Enums\FulfillmentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dibuat & diubah hanya oleh ShippingProvider/service.
 */
class Shipment extends Model
{
    use HasFactory;

    protected $guarded = ['*'];

    protected $hidden = ['pickup_code_hash', 'pickup_code_nonce'];

    protected function casts(): array
    {
        return [
            'method' => FulfillmentMethod::class,
            'shipping_cost' => 'integer',
            'pickup_code_attempts' => 'integer',
            'ready_for_pickup_at' => 'datetime',
            'pickup_locked_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'last_tracked_at' => 'datetime',
            'tracking_events' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }
}
