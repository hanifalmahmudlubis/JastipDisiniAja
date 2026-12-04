<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ShippingMethod;
use App\Exceptions\DomainRuleException;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Membuat order dari keranjang satu trip (PRD §5.5). Kuota dikunci dengan transaksi + lockForUpdate
 * sehingga dua pembeli tidak bisa mengambil kuota terakhir bersamaan (PRD §12).
 */
class CheckoutService
{
    public function __construct(
        private OrderCodeGenerator $codes,
        private PaymentGateway $payments,
    ) {}

    public function checkout(User $buyer, Trip $trip, FulfillmentMethod $method, ?PickupPoint $point, ?Address $address, ?string $note): Order
    {
        if (! $buyer->isBuyer()) {
            throw new DomainRuleException('Akun penjual atau admin tidak bisa memesan jastip. Gunakan akun pembeli.');
        }
        if ($buyer->id === $trip->seller_id) {
            throw new DomainRuleException('Kamu tidak bisa memesan dari trip milikmu sendiri.');
        }

        $this->validateFulfillment($buyer, $trip, $method, $point, $address);

        $order = DB::transaction(function () use ($buyer, $trip, $method, $point, $address, $note) {
            /** @var Trip $lockedTrip */
            $lockedTrip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            if (! $lockedTrip->isOpenForOrders()) {
                throw new DomainRuleException('Trip sudah ditutup, pesanan tidak bisa dibuat.');
            }

            $items = CartItem::query()->where('user_id', $buyer->id)->where('trip_id', $trip->id)->get();
            if ($items->isEmpty()) {
                throw new DomainRuleException('Keranjang untuk trip ini kosong.');
            }

            // Kunci produk dengan urutan id tetap (hindari deadlock).
            $products = Product::query()->whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $fees = 0;
            $weight = 0;
            foreach ($items as $item) {
                $product = $products->get($item->product_id);
                if (! $product || $product->trip_id !== $trip->id || $product->status !== ProductStatus::Active) {
                    throw new DomainRuleException('Ada barang di keranjang yang sudah tidak tersedia. Periksa keranjangmu.');
                }
                if ($item->qty > $product->remainingQuota()) {
                    throw new DomainRuleException("Maaf, kuota \"{$product->name}\" sudah habis atau tidak cukup.");
                }
                $subtotal += $product->estimated_price * $item->qty;
                $fees += $product->jastip_fee * $item->qty;
                $weight += $product->weight_gram * $item->qty;
            }

            $this->assertTripQuota($lockedTrip, $weight);

            $order = new Order([
                'fulfillment_method' => $method,
                'pickup_point_id' => $method === FulfillmentMethod::Pickup ? $point?->id : null,
                'address_snapshot' => $method === FulfillmentMethod::Delivery ? $address?->loadMissing('city')->toSnapshot() : null,
                'note' => $note,
            ]);
            $order->forceFill([
                'code' => $this->codes->next(),
                'buyer_id' => $buyer->id,
                'trip_id' => $trip->id,
                'seller_id' => $trip->seller_id,
                'status' => OrderStatus::PendingPayment,
                'subtotal_estimated' => $subtotal,
                'fee_total' => $fees,
                'shipping_cost' => 0,
                'adjustment_total' => 0,
                'grand_total' => $subtotal + $fees,
                'payment_due_at' => now()->addHours(Setting::int('payment_due_hours', 24)),
                'status_changed_at' => now(),
            ])->save();

            foreach ($items as $item) {
                $product = $products->get($item->product_id);
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'variant' => $item->variant ?: null,
                    'qty' => $item->qty,
                    'estimated_price' => $product->estimated_price,
                    'jastip_fee' => $product->jastip_fee,
                    'weight_gram' => $product->weight_gram,
                ]);
                $product->increment('sold_count', $item->qty);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::PendingPayment,
                'actor_id' => $buyer->id,
                'note' => 'Pesanan dibuat',
            ]);

            CartItem::query()->whereIn('id', $items->pluck('id'))->delete();

            // Tagihan dibuat di dalam transaksi: bila gagal, order & reservasi kuota ikut dibatalkan.
            $this->payments->createPayment($order->load('seller.sellerProfile'));

            return $order;
        }, attempts: 3);

        return $order;
    }

    private function validateFulfillment(User $buyer, Trip $trip, FulfillmentMethod $method, ?PickupPoint $point, ?Address $address): void
    {
        $methods = $trip->shipping_methods ?? [];

        if ($method === FulfillmentMethod::Pickup) {
            if (! in_array(ShippingMethod::Pickup->value, $methods, true)) {
                throw new DomainRuleException('Trip ini tidak melayani ambil di tempat.');
            }
            if (! $point || ! $trip->pickupPoints()->whereKey($point->id)->where('is_active', true)->exists()) {
                throw new DomainRuleException('Pilih titik ambil yang tersedia untuk trip ini.');
            }

            return;
        }

        if (! array_intersect([ShippingMethod::Courier->value, ShippingMethod::Cod->value], $methods)) {
            throw new DomainRuleException('Trip ini tidak melayani pengiriman.');
        }
        if (! $address || $address->user_id !== $buyer->id) {
            throw new DomainRuleException('Pilih alamat pengiriman dari buku alamatmu.');
        }
    }

    private function assertTripQuota(Trip $trip, int $newWeight): void
    {
        $active = $trip->orders()->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Refunded]);

        if ($trip->quota_orders !== null && (clone $active)->count() >= $trip->quota_orders) {
            throw new DomainRuleException('Kuota pesanan trip ini sudah penuh.');
        }

        if ($trip->quota_weight_gram !== null) {
            $used = (int) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.trip_id', $trip->id)
                ->whereNotIn('orders.status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
                ->where('order_items.status', 'active')
                ->sum(DB::raw('order_items.weight_gram * order_items.qty'));

            if ($used + $newWeight > $trip->quota_weight_gram) {
                throw new DomainRuleException('Kapasitas bagasi trip ini sudah penuh.');
            }
        }
    }
}
