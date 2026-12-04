<?php

namespace Tests\Feature\Integrations;

use App\Enums\PaymentStatus;
use App\Exceptions\InvalidWebhookSignature;
use App\Models\Payment;
use App\Services\Payment\ManualPaymentGateway;
use Illuminate\Http\Request;

/**
 * Driver palsu untuk test integrasi (CLAUDE.md: integrasi diuji memakai driver fake, bukan API sungguhan).
 * Signature valid = header X-Signature "good".
 */
class FakePaymentGateway extends ManualPaymentGateway
{
    public function handleWebhook(Request $request): ?Payment
    {
        if ($request->header('X-Signature') !== 'good') {
            throw new InvalidWebhookSignature('Signature tidak cocok.');
        }

        $payment = Payment::query()->where('provider_ref', $request->input('ref'))->first();
        $payment?->forceFill(['status' => PaymentStatus::Accepted, 'verified_at' => now()])->save();

        return $payment;
    }

    public function supportsAutoVerification(): bool
    {
        return true;
    }
}
