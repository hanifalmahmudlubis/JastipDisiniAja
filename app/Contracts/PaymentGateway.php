<?php

namespace App\Contracts;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payment\PaymentResult;
use Illuminate\Http\Request;

/**
 * Kontrak pembayaran (PRD §5.13). Kode aplikasi HANYA boleh memakai interface ini (CLAUDE.md §Integrasi).
 * Driver aktif dipilih dari config/payment.php (PAYMENT_DRIVER).
 */
interface PaymentGateway
{
    /** Membuat tagihan untuk order (manual: instruksi transfer ke rekening penjual). */
    public function createPayment(Order $order): PaymentResult;

    /** Status pembayaran terkini (manual: status verifikasi penjual). */
    public function getStatus(Payment $payment): string;

    /** Notifikasi dari gateway; wajib verifikasi signature & idempoten. Manual: tidak dipakai. */
    public function handleWebhook(Request $request): ?Payment;

    /** Refund (manual: penjual mengunggah bukti refund). */
    public function refund(Payment $payment, int $amount): PaymentResult;

    /** true bila pembayaran terverifikasi otomatis (API); false bila perlu konfirmasi penjual. */
    public function supportsAutoVerification(): bool;
}
