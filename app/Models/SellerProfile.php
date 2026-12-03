<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * `verification_status` dan angka statistik tidak fillable — diubah lewat service.
 */
#[Fillable(['shop_name', 'bio', 'phone', 'city_id', 'bank_name', 'bank_account_no', 'bank_account_name'])]
#[Hidden(['id_document_path', 'selfie_path'])]
class SellerProfile extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'verification_status' => VerificationStatus::class,
            'rating_avg' => 'float',
            'dispute_rate' => 'float',
            'is_trusted' => 'boolean',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
