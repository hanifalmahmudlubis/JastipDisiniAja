<?php

namespace App\Services\Shipping;

/** Tarif ongkir satu layanan kurir (DTO). */
final class ShippingRate
{
    public function __construct(
        public readonly string $courierCode,
        public readonly string $courierName,
        public readonly string $serviceCode,
        public readonly int $price,
        public readonly ?string $etd = null,
    ) {}
}
