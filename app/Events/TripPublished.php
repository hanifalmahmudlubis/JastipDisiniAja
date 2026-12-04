<?php

namespace App\Events;

use App\Models\Trip;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class TripPublished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Trip $trip) {}
}
