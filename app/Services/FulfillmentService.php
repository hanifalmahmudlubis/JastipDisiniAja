<?php

namespace App\Services;

use App\Contracts\ShippingProvider;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\PickupLockedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Kirim (resi) atau ambil di tempat (kode 6 digit) — PRD §5.7a, desain §5.8.
 */
class FulfillmentService
{
    public const MAX_PICKUP_ATTEMPTS = 5;

    public function __construct(private OrderStatusService $status, private ShippingProvider $shipping) {}

    public function ship(Order $order, User $seller, string $courier, string $trackingNo, ?UploadedFile $photo = null): Shipment
    {
        $this->assertReadyToHandOver($order, FulfillmentMethod::Delivery);

        return DB::transaction(function () use ($order, $seller, $courier, $trackingNo, $photo) {
            $shipment = $this->shipping->createShipment($order, [
                'method' => FulfillmentMethod::Delivery,
                'courier' => $courier,
                'tracking_no' => strtoupper($trackingNo),
                'shipping_cost' => $order->shipping_cost,
                'package_photo_path' => $photo?->store("packages/{$order->id}", 'local'),
                'shipped_at' => now(),
            ]);

            $this->status->transition($order, OrderStatus::Shipped, $seller, "Dikirim via {$courier}, resi ".strtoupper($trackingNo));

            return $shipment;
        });
    }

    public function readyForPickup(Order $order, User $seller, string $schedule): Shipment
    {
        $this->assertReadyToHandOver($order, FulfillmentMethod::Pickup);

        return DB::transaction(function () use ($order, $seller, $schedule) {
            $nonce = Str::random(32);
            $shipment = $this->shipping->createShipment($order, [
                'method' => FulfillmentMethod::Pickup,
                'pickup_point_id' => $order->pickup_point_id,
                'pickup_schedule' => $schedule,
                'ready_for_pickup_at' => now(),
                'pickup_code_nonce' => $nonce,
                'pickup_code_hash' => Hash::make($this->deriveCode($order->id, $nonce)),
                'pickup_code_attempts' => 0,
                'pickup_locked_at' => null,
            ]);

            $this->status->transition($order, OrderStatus::ReadyForPickup, $seller, "Siap diambil: {$schedule}");

            return $shipment;
        });
    }

    /**
     * Kode untuk ditampilkan HANYA ke pembeli. DB hanya menyimpan hash + nonce; kode diturunkan
     * ulang dari HMAC(APP_KEY), jadi isi database saja tidak membocorkan kode (desain §5.8).
     */
    public function pickupCodeFor(Order $order): ?string
    {
        $nonce = $order->shipment?->pickup_code_nonce;

        return $nonce ? $this->deriveCode($order->id, $nonce) : null;
    }

    public function verifyPickupCode(Order $order, User $seller, string $code): void
    {
        if ($order->status !== OrderStatus::ReadyForPickup) {
            throw new DomainRuleException('Pesanan belum berstatus siap diambil.');
        }

        $result = DB::transaction(function () use ($order, $seller, $code) {
            /** @var Shipment $shipment */
            $shipment = Shipment::query()->where('order_id', $order->id)->lockForUpdate()->firstOrFail();

            if ($shipment->pickup_locked_at) {
                return 'locked';
            }

            if (! Hash::check($code, (string) $shipment->pickup_code_hash)) {
                $attempts = $shipment->pickup_code_attempts + 1;
                $shipment->forceFill([
                    'pickup_code_attempts' => $attempts,
                    'pickup_locked_at' => $attempts >= self::MAX_PICKUP_ATTEMPTS ? now() : null,
                ])->save();

                return $attempts >= self::MAX_PICKUP_ATTEMPTS ? 'just_locked' : 'wrong:'.(self::MAX_PICKUP_ATTEMPTS - $attempts);
            }

            $shipment->forceFill(['delivered_at' => now()])->save();
            $this->status->transition($order, OrderStatus::Delivered, $seller, 'Kode ambil cocok, barang diserahkan');

            return 'ok';
        });

        if ($result === 'just_locked') {
            Notification::send(User::query()->where('role', UserRole::Admin)->get(), new PickupLockedNotification($order));
        }

        match (true) {
            $result === 'ok' => null,
            $result === 'locked', $result === 'just_locked' => throw new DomainRuleException('Verifikasi kode terkunci setelah 5 kali salah. Admin sudah diberi tahu.'),
            default => throw new DomainRuleException('Kode salah. Sisa percobaan: '.substr($result, 6).'.'),
        };
    }

    public function confirmReceived(Order $order, User $buyer): void
    {
        $this->status->transition($order, OrderStatus::Delivered, $buyer, 'Pesanan diterima pembeli');
        $order->shipment?->forceFill(['delivered_at' => now()])->save();
    }

    /** Admin membuka kunci & membuat kode baru (dicatat audit oleh pemanggil). */
    public function resetPickupCode(Order $order): void
    {
        $nonce = Str::random(32);
        $order->shipment?->forceFill([
            'pickup_code_nonce' => $nonce,
            'pickup_code_hash' => Hash::make($this->deriveCode($order->id, $nonce)),
            'pickup_code_attempts' => 0,
            'pickup_locked_at' => null,
        ])->save();
    }

    private function deriveCode(int $orderId, string $nonce): string
    {
        $key = (string) config('app.key');
        $hash = hash_hmac('sha256', "pickup:{$orderId}:{$nonce}", $key);

        return str_pad((string) (hexdec(substr($hash, 0, 12)) % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    private function assertReadyToHandOver(Order $order, FulfillmentMethod $expected): void
    {
        if ($order->status !== OrderStatus::Purchased) {
            throw new DomainRuleException('Barang harus berstatus "Barang Dibeli" sebelum dikirim atau disiapkan.');
        }
        if ($order->fulfillment_method !== $expected) {
            throw new DomainRuleException($expected === FulfillmentMethod::Pickup
                ? 'Pesanan ini dikirim, bukan diambil di tempat.'
                : 'Pesanan ini diambil di tempat, bukan dikirim.');
        }
        $pendingRefund = $order->payments()->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)->exists();
        if ($pendingRefund) {
            throw new DomainRuleException('Selesaikan dulu refund selisih harga ke pembeli (unggah buktinya).');
        }
    }
}
