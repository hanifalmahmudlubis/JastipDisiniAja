<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'rating', 'rating_accuracy', 'rating_communication', 'rating_timeliness', 'rating_packaging',
    'comment', 'tags', 'is_anonymous',
])]
class Review extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'tags' => 'array',
            'is_anonymous' => 'boolean',
            'is_hidden' => 'boolean',
            'seller_replied_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ReviewPhoto::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    /** Nama tersamar untuk ulasan anonim, mis. "h***d". */
    public function displayName(): string
    {
        $name = (string) $this->buyer?->name;
        if (! $this->is_anonymous || mb_strlen($name) < 2) {
            return $name;
        }

        return mb_substr($name, 0, 1).'***'.mb_substr($name, -1);
    }
}
