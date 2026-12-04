<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Driver AKTIF: transfer langsung ke rekening penjual + upload bukti, dikonfirmasi penjual (PRD §5.6).
 * Platform tidak memegang uang (PRD §11 — bukan rekber).
 */
class ManualPaymentGateway implements PaymentGateway
{
    public function createPayment(Order $order): PaymentResult
    {
        $payment = Payment::query()->forceCreate([
            'order_id' => $order->id,
            'type' => PaymentType::Payment,
            'amount' => $order->grand_total,
            'status' => PaymentStatus::Waiting,
            'provider' => 'manual',
            'expires_at' => $order->payment_due_at,
        ]);

        $profile = $order->seller->sellerProfile;

        return new PaymentResult($payment, instructions: [
            'bank' => (string) $profile?->bank_name,
            'account_no' => (string) $profile?->bank_account_no,
            'account_name' => (string) $profile?->bank_account_name,
        ]);
    }

    public function getStatus(Payment $payment): string
    {
        return $payment->status->value;
    }

    public function handleWebhook(Request $request): ?Payment
    {
        return null; // mode manual tidak menerima webhook
    }

    public function refund(Payment $payment, int $amount): PaymentResult
    {
        $refund = Payment::query()->forceCreate([
            'order_id' => $payment->order_id,
            'type' => PaymentType::Refund,
            'amount' => $amount,
            'status' => PaymentStatus::Waiting,
            'provider' => 'manual',
        ]);

        return new PaymentResult($refund);
    }

    public function supportsAutoVerification(): bool
    {
        return false;
    }
}
