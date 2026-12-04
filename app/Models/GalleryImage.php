<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** `seller_id`, `trip_id`, `path` diisi lewat GalleryService (bukan mass-assignment dari request). */
#[Fillable(['caption'])]
class GalleryImage extends Model
{
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
