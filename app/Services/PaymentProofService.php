<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Upload & verifikasi bukti transfer manual (PRD §5.6). Status order lewat OrderStatusService.
 */
class PaymentProofService
{
    public function __construct(private OrderStatusService $status) {}

    public function upload(Order $order, User $buyer, UploadedFile $file): Payment
    {
        $payment = $order->payments()->where('type', PaymentType::Payment)->latest('id')->first();
        if (! $payment) {
            throw new DomainRuleException('Tagihan pembayaran tidak ditemukan.');
        }

        $path = $file->store("payment-proofs/{$order->id}", 'local');

        DB::transaction(function () use ($order, $buyer, $payment, $path) {
            $payment->forceFill([
                'proof_path' => $path,
                'proof_uploaded_at' => now(),
                'status' => PaymentStatus::Waiting,
                'rejection_reason' => null,
            ])->save();

            $this->status->transition($order, OrderStatus::WaitingVerification, $buyer, 'Bukti transfer diunggah');
        });

        return $payment;
    }

    public function accept(Order $order, User $seller): void
    {
        DB::transaction(function () use ($order, $seller) {
            $payment = $this->latestProof($order);
            $payment->forceFill(['status' => PaymentStatus::Accepted, 'verified_by' => $seller->id, 'verified_at' => now()])->save();
            $this->status->transition($order, OrderStatus::Paid, $seller, 'Pembayaran diterima');
        });
    }

    public function reject(Order $order, User $seller, string $reason): void
    {
        DB::transaction(function () use ($order, $seller, $reason) {
            $payment = $this->latestProof($order);
            $payment->forceFill([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
                'verified_by' => $seller->id,
                'verified_at' => now(),
            ])->save();
            $this->status->transition($order, OrderStatus::PendingPayment, $seller, "Bukti ditolak: {$reason}");

            // Beri waktu 24 jam lagi untuk upload ulang.
            $order->forceFill(['payment_due_at' => now()->addDay()])->save();
            $payment->replicate(['proof_path', 'proof_uploaded_at', 'rejection_reason', 'verified_by', 'verified_at'])
                ->forceFill(['status' => PaymentStatus::Waiting, 'expires_at' => $order->payment_due_at])->save();
        });
    }

    private function latestProof(Order $order): Payment
    {
        $payment = $order->payments()->where('type', PaymentType::Payment)->whereNotNull('proof_path')->latest('id')->first();
        if (! $payment) {
            throw new DomainRuleException('Belum ada bukti transfer untuk diverifikasi.');
        }

        return $payment;
    }
}
