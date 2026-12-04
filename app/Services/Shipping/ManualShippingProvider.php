<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Enums\FulfillmentMethod;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Http\Request;

/**
 * Driver AKTIF: ongkir, kurir, dan resi diisi penjual (PRD §5.7a, §5.13).
 */
class ManualShippingProvider implements ShippingProvider
{
    public function getRates(string $origin, string $destination, int $weightGram, array $couriers): array
    {
        return [];
    }

    public function createShipment(Order $order, array $data = []): Shipment
    {
        // Shipment tidak menerima mass-assignment dari request; diisi eksplisit di sini.
        $shipment = Shipment::query()->where('order_id', $order->id)->first() ?? new Shipment;
        $shipment->forceFill(array_merge([
            'order_id' => $order->id,
            'method' => $order->fulfillment_method ?? FulfillmentMethod::Delivery,
            'pickup_point_id' => $order->pickup_point_id,
            'provider' => 'manual',
        ], $data))->save();

        return $shipment;
    }

    public function track(Shipment $shipment): array
    {
        return [];
    }

    public function handleWebhook(Request $request): ?Shipment
    {
        return null;
    }

    /** Tautan pelacakan publik per kurir (mode manual). */
    public static function trackingUrl(?string $courier, ?string $trackingNo): ?string
    {
        if (! $courier || ! $trackingNo) {
            return null;
        }

        return match (strtolower(trim($courier))) {
            'jne' => 'https://www.jne.co.id/tracking-package',
            'j&t', 'jnt', 'j&t express' => 'https://jet.co.id/track',
            'sicepat' => 'https://www.sicepat.com/checkAwb',
            'pos', 'pos indonesia' => 'https://www.posindonesia.co.id/id/tracking',
            'anteraja' => 'https://anteraja.id/tracking',
            default => null,
        };
    }
}
