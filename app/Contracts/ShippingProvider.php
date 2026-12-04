<?php

namespace App\Contracts;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\ShippingRate;
use App\Services\Shipping\TrackingEvent;
use Illuminate\Http\Request;

/**
 * Kontrak pengiriman (PRD §5.13). Kode aplikasi HANYA memakai interface ini.
 * Driver aktif dari config/shipping.php (SHIPPING_DRIVER).
 */
interface ShippingProvider
{
    /** @return list<ShippingRate> tarif per kurir/layanan (manual: kosong → ongkir diisi penjual). */
    public function getRates(string $origin, string $destination, int $weightGram, array $couriers): array;

    /** Buat pengiriman (manual: kurir + resi diisi penjual). */
    public function createShipment(Order $order, array $data = []): Shipment;

    /** @return list<TrackingEvent> riwayat (manual: kosong, pakai tautan situs kurir). */
    public function track(Shipment $shipment): array;

    /** Webhook status kurir; wajib verifikasi signature & idempoten. Manual: tidak dipakai. */
    public function handleWebhook(Request $request): ?Shipment;
}
