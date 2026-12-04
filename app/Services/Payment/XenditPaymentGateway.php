<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Integrations\RequiresApiKey;
use Illuminate\Http\Request;

/**
 * TEMPLATE driver Xendit (PRD §5.13). Belum aktif.
 *
 * Checklist: isi XENDIT_SECRET_KEY & XENDIT_WEBHOOK_TOKEN di .env, lengkapi TODO sesuai dokumentasi resmi
 * Xendit (Invoice API), daftarkan webhook POST {APP_URL}/webhooks/payment/xendit, uji sandbox, ganti PAYMENT_DRIVER.
 */
class XenditPaymentGateway implements PaymentGateway
{
    use RequiresApiKey;

    protected function providerName(): string
    {
        return 'Xendit';
    }

    protected function requiredKeys(): array
    {
        return [config('payment.xendit.secret_key'), config('payment.xendit.webhook_token')];
    }

    public function createPayment(Order $order): PaymentResult
    {
        $this->ensureConfigured();
        // TODO: buat invoice (external_id = $order->code, amount = $order->grand_total), simpan invoice_url & id.
        $this->notImplemented(__FUNCTION__);
    }

    public function getStatus(Payment $payment): string
    {
        $this->ensureConfigured();
        // TODO: ambil status invoice berdasarkan provider_ref.
        $this->notImplemented(__FUNCTION__);
    }

    public function handleWebhook(Request $request): ?Payment
    {
        $this->ensureConfigured();
        // Verifikasi token callback (header x-callback-token harus sama dengan XENDIT_WEBHOOK_TOKEN).
        if (! hash_equals((string) config('payment.xendit.webhook_token'), (string) $request->header('x-callback-token'))) {
            throw new InvalidWebhookSignature('Token callback Xendit tidak cocok.');
        }
        // TODO: cek ulang status invoice lewat API, update Payment & order secara idempoten.
        $this->notImplemented(__FUNCTION__);
    }

    public function refund(Payment $payment, int $amount): PaymentResult
    {
        $this->ensureConfigured();
        // TODO: refund lewat API Xendit bila didukung kanal pembayaran.
        $this->notImplemented(__FUNCTION__);
    }

    public function supportsAutoVerification(): bool
    {
        return true;
    }
}
