<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tidak ada atribut fillable dari request: dibuat & diubah hanya oleh PaymentGateway/service.
 */
class Payment extends Model
{
    use HasFactory;

    protected $guarded = ['*'];

    protected $hidden = ['raw_response'];

    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'proof_uploaded_at' => 'datetime',
            'verified_at' => 'datetime',
            'buyer_confirmed_at' => 'datetime',
            'buyer_rejected_at' => 'datetime',
            'expires_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
