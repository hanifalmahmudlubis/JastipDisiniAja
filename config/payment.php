<?php

use App\Services\Payment\ManualPaymentGateway;
use App\Services\Payment\MidtransPaymentGateway;
use App\Services\Payment\XenditPaymentGateway;

/*
| Driver pembayaran (PRD §5.13). API key HANYA dari .env — jangan ditulis di sini.
| manual   : transfer + upload bukti (aktif)
| midtrans : template (isi key + lengkapi driver)
| xendit   : template
*/

return [
    'driver' => env('PAYMENT_DRIVER', 'manual'),

    'drivers' => [
        'manual' => ManualPaymentGateway::class,
        'midtrans' => MidtransPaymentGateway::class,
        'xendit' => XenditPaymentGateway::class,
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY'),
        'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
    ],
];
