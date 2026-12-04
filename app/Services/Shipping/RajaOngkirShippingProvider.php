<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Integrations\RequiresApiKey;
use Illuminate\Http\Request;

/**
 * TEMPLATE driver RajaOngkir (cek ongkir). Belum aktif (PRD §5.13).
 * Checklist: isi RAJAONGKIR_API_KEY, petakan cities.rajaongkir_city_id, lengkapi TODO sesuai dokumentasi resmi.
 */
class RajaOngkirShippingProvider implements ShippingProvider
{
    use RequiresApiKey;

    protected function providerName(): string
    {
        return 'RajaOngkir';
    }

    protected function requiredKeys(): array
    {
        return [config('shipping.rajaongkir.api_key')];
    }

    public function getRates(string $origin, string $destination, int $weightGram, array $couriers): array
    {
        $this->ensureConfigured();
        // TODO: panggil endpoint cost dengan origin/destination (rajaongkir_city_id), weight, courier;
        //       kembalikan list ShippingRate.
        $this->notImplemented(__FUNCTION__);
    }

    public function createShipment(Order $order, array $data = []): Shipment
    {
        // RajaOngkir hanya cek ongkir: resi tetap diisi penjual seperti mode manual.
        return (new ManualShippingProvider)->createShipment($order, $data);
    }

    public function track(Shipment $shipment): array
    {
        $this->ensureConfigured();
        // TODO: (opsional, paket berbayar) lacak resi lewat endpoint waybill.
        $this->notImplemented(__FUNCTION__);
    }

    public function handleWebhook(Request $request): ?Shipment
    {
        return null; // RajaOngkir tidak mengirim webhook.
    }
}
