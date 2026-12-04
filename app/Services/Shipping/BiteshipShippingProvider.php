<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Integrations\RequiresApiKey;
use Illuminate\Http\Request;

/**
 * TEMPLATE driver Biteship (ongkir + order kurir + tracking). Belum aktif (PRD §5.13).
 * Checklist: isi BITESHIP_API_KEY, petakan biteship_area_id, lengkapi TODO, daftarkan webhook
 * POST {APP_URL}/webhooks/shipping/biteship, uji sandbox, ganti SHIPPING_DRIVER.
 */
class BiteshipShippingProvider implements ShippingProvider
{
    use RequiresApiKey;

    protected function providerName(): string
    {
        return 'Biteship';
    }

    protected function requiredKeys(): array
    {
        return [config('shipping.biteship.api_key')];
    }

    public function getRates(string $origin, string $destination, int $weightGram, array $couriers): array
    {
        $this->ensureConfigured();
        // TODO: panggil endpoint rates dengan origin/destination area & items; kembalikan list ShippingRate.
        $this->notImplemented(__FUNCTION__);
    }

    public function createShipment(Order $order, array $data = []): Shipment
    {
        $this->ensureConfigured();
        // TODO: buat order kurir, simpan provider_ref, tracking_no (waybill), label_url ke Shipment.
        $this->notImplemented(__FUNCTION__);
    }

    public function track(Shipment $shipment): array
    {
        $this->ensureConfigured();
        // TODO: ambil riwayat tracking, petakan ke TrackingEvent[], simpan ke shipments.tracking_events.
        $this->notImplemented(__FUNCTION__);
    }

    public function handleWebhook(Request $request): ?Shipment
    {
        $this->ensureConfigured();
        // TODO: verifikasi keaslian webhook sesuai dokumentasi Biteship; tolak dengan InvalidWebhookSignature.
        //       Lalu update status shipped/delivered lewat OrderStatusService secara idempoten.
        if (! $request->hasHeader('Authorization') && ! $request->hasHeader('X-Biteship-Signature')) {
            throw new InvalidWebhookSignature('Webhook Biteship tanpa tanda tangan.');
        }
        $this->notImplemented(__FUNCTION__);
    }
}
