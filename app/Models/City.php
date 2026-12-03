<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    /** "Kota Medan" / "Kab. Deli Serdang" */
    public function getDisplayNameAttribute(): string
    {
        return $this->name;
    }

    public function tripsAsDestination(): HasMany
    {
        return $this->hasMany(Trip::class, 'destination_city_id');
    }
}
