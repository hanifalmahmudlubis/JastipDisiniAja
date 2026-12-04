<?php

namespace App\Services\Shipping;

use Carbon\CarbonInterface;

/** Satu kejadian pelacakan paket (DTO). */
final class TrackingEvent
{
    public function __construct(
        public readonly CarbonInterface $at,
        public readonly string $description,
        public readonly ?string $location = null,
    ) {}
}
