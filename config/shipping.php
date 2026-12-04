<?php

use App\Services\Shipping\BiteshipShippingProvider;
use App\Services\Shipping\ManualShippingProvider;
use App\Services\Shipping\RajaOngkirShippingProvider;

/*
| Driver pengiriman (PRD §5.13). API key HANYA dari .env.
| manual     : ongkir & resi diisi penjual (aktif)
| rajaongkir : template (cek ongkir)
| biteship   : template (ongkir + order kurir + tracking)
*/

return [
    'driver' => env('SHIPPING_DRIVER', 'manual'),

    'drivers' => [
        'manual' => ManualShippingProvider::class,
        'rajaongkir' => RajaOngkirShippingProvider::class,
        'biteship' => BiteshipShippingProvider::class,
    ],

    'origin_default' => env('SHIPPING_ORIGIN_DEFAULT'),

    'rajaongkir' => [
        'api_key' => env('RAJAONGKIR_API_KEY'),
    ],

    'biteship' => [
        'api_key' => env('BITESHIP_API_KEY'),
    ],
];
