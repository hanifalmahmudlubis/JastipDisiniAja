<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Integrations\RequiresApiKey;
use Illuminate\Http\Request;

/**
 * TEMPLATE driver Midtrans (PRD §5.13). Belum aktif — tidak ada logika palsu atau URL tebakan.
 *
 * Checklist saat API dibeli:
 *  1. Isi MIDTRANS_SERVER_KEY / MIDTRANS_CLIENT_KEY di .env (sandbox dulu).
 *  2. Lengkapi setiap TODO di bawah mengikuti dokumentasi resmi Midtrans (Snap API).
 *  3. Daftarkan URL webhook: POST {APP_URL}/webhooks/payment/midtrans di dashboard Midtrans.
 *  4. Uji dengan sandbox, lalu ubah PAYMENT_DRIVER=midtrans dan jalankan `php artisan config:cache`.
 */
class MidtransPaymentGateway implements PaymentGateway
{
    use RequiresApiKey;

    protected function providerName(): string
    {
        return 'Midtrans';
    }

    protected function requiredKeys(): array
    {
        return [config('payment.midtrans.server_key'), config('payment.midtrans.client_key')];
    }

    public function createPayment(Order $order): PaymentResult
    {
        $this->ensureConfigured();
        // TODO: buat transaksi Snap (order_id = $order->code, gross_amount = $order->grand_total),
        //       simpan Payment dengan provider='midtrans', provider_ref, payment_url (redirect_url), expires_at, raw_response.
        $this->notImplemented(__FUNCTION__);
    }

    public function getStatus(Payment $payment): string
    {
        $this->ensureConfigured();
        // TODO: panggil API status transaksi berdasarkan $payment->provider_ref dan petakan ke PaymentStatus.
        $this->notImplemented(__FUNCTION__);
    }

    public function handleWebhook(Request $request): ?Payment
    {
        $this->ensureConfigured();
        // TODO: verifikasi signature_key sesuai dokumentasi Midtrans (hash SHA512 dari order_id, status_code,
        //       gross_amount, dan server key) — tolak dengan InvalidWebhookSignature bila tidak cocok.
        //       Lalu cek ulang status lewat API (jangan percaya payload saja), update Payment & status order
        //       lewat OrderStatusService secara idempoten.
        if (! $request->filled('signature_key')) {
            throw new InvalidWebhookSignature('Signature Midtrans tidak ada.');
        }
        $this->notImplemented(__FUNCTION__);
    }

    public function refund(Payment $payment, int $amount): PaymentResult
    {
        $this->ensureConfigured();
        // TODO: panggil API refund Midtrans bila metode pembayaran mendukung; catat Payment type=refund.
        $this->notImplemented(__FUNCTION__);
    }

    public function supportsAutoVerification(): bool
    {
        return true;
    }
}
