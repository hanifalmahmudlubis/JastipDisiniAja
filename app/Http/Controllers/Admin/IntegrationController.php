<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebhookLog;
use Illuminate\View\View;

/**
 * Halaman Integrasi admin (PRD §5.12, DESIGN.md §5.8): driver aktif & status key (terisi/belum) —
 * nilai API key TIDAK pernah ditampilkan — serta 50 log webhook terakhir.
 */
class IntegrationController extends Controller
{
    public function __invoke(): View
    {
        $payment = [
            'active' => config('payment.driver'),
            'drivers' => [
                'manual' => true,
                'midtrans' => filled(config('payment.midtrans.server_key')) && filled(config('payment.midtrans.client_key')),
                'xendit' => filled(config('payment.xendit.secret_key')) && filled(config('payment.xendit.webhook_token')),
            ],
        ];
        $shipping = [
            'active' => config('shipping.driver'),
            'drivers' => [
                'manual' => true,
                'rajaongkir' => filled(config('shipping.rajaongkir.api_key')),
                'biteship' => filled(config('shipping.biteship.api_key')),
            ],
        ];

        return view('admin.integrations', [
            'payment' => $payment,
            'shipping' => $shipping,
            'logs' => WebhookLog::query()->latest('id')->limit(50)->get(),
        ]);
    }
}
