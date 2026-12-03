<?php

namespace App\Models;

use App\Enums\CustomRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'description', 'reference_url', 'qty'])]
class CustomRequest extends Model
{
    protected function casts(): array
    {
        return [
            'status' => CustomRequestStatus::class,
            'qty' => 'integer',
            'quoted_price' => 'integer',
            'quoted_fee' => 'integer',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
