<?php

namespace App\Services;

use App\Enums\CustomRequestStatus;
use App\Enums\ProductStatus;
use App\Exceptions\DomainRuleException;
use App\Models\CustomRequest;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\CustomRequestAnsweredNotification;
use App\Notifications\CustomRequestReceivedNotification;
use Illuminate\Support\Facades\DB;

/**
 * Request barang custom (PRD Could, desain §6): pembeli minta barang di luar daftar → penjual memberi harga
 * → produk custom (hanya terlihat pemohon) otomatis masuk keranjang pembeli.
 */
class CustomRequestService
{
    public const MAX_PENDING_PER_TRIP = 5;

    public function __construct(private CartService $cart, private ContentModeration $moderation) {}

    public function submit(User $buyer, Trip $trip, array $data): CustomRequest
    {
        if ($trip->seller_id === $buyer->id) {
            throw new DomainRuleException('Kamu tidak bisa meminta barang di trip milikmu sendiri.');
        }
        if (! $trip->isOpenForOrders()) {
            throw new DomainRuleException('Trip ini sudah tidak menerima pesanan.');
        }

        $pending = CustomRequest::query()->where('trip_id', $trip->id)->where('buyer_id', $buyer->id)
            ->where('status', CustomRequestStatus::Pending)->count();
        if ($pending >= self::MAX_PENDING_PER_TRIP) {
            throw new DomainRuleException('Kamu masih punya '.self::MAX_PENDING_PER_TRIP.' permintaan yang belum dijawab di trip ini.');
        }

        $request = new CustomRequest($data);
        $request->forceFill(['trip_id' => $trip->id, 'buyer_id' => $buyer->id, 'status' => CustomRequestStatus::Pending])->save();

        $trip->seller?->notify(new CustomRequestReceivedNotification($request));

        return $request;
    }

    /** Penjual menerima dengan harga & fee → produk custom + masuk keranjang pemohon. */
    public function quote(CustomRequest $request, int $price, int $fee, int $categoryId): Product
    {
        $product = DB::transaction(function () use ($request, $price, $fee, $categoryId) {
            $request = CustomRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($request);
            if (! $request->trip->isOpenForOrders()) {
                throw new DomainRuleException('Trip sudah tidak menerima pesanan, permintaan tidak bisa diterima.');
            }

            $product = new Product([
                'category_id' => $categoryId,
                'name' => $request->name,
                'description' => $request->description,
                'estimated_price' => $price,
                'jastip_fee' => $fee,
                'quota' => $request->qty,
            ]);
            $product->forceFill([
                'trip_id' => $request->trip_id,
                'is_custom' => true,
                'custom_for_user_id' => $request->buyer_id,
            ]);
            $hold = $this->moderation->holdReasonFor($product);
            $product->forceFill(['status' => $hold ? ProductStatus::Held : ProductStatus::Active, 'held_reason' => $hold])->save();

            $request->forceFill([
                'status' => CustomRequestStatus::Accepted,
                'quoted_price' => $price,
                'quoted_fee' => $fee,
                'product_id' => $product->id,
            ])->save();

            return $product;
        });

        // Masuk keranjang di luar transaksi: bila gagal (mis. produk ditahan moderasi) pembeli tetap bisa menambah manual.
        if ($product->status === ProductStatus::Active) {
            try {
                $this->cart->add($request->buyer, $product->load('trip'), $product->quota);
            } catch (DomainRuleException) {
                // abaikan — status permintaan tetap diterima
            }
        }

        $request->buyer?->notify(new CustomRequestAnsweredNotification($request->fresh()));

        return $product;
    }

    public function reject(CustomRequest $request, string $reason): void
    {
        DB::transaction(function () use ($request, $reason) {
            $locked = CustomRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($locked);
            $locked->forceFill(['status' => CustomRequestStatus::Rejected, 'rejection_reason' => $reason])->save();
        });

        $request->buyer?->notify(new CustomRequestAnsweredNotification($request->fresh()));
    }

    public function cancel(CustomRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $locked = CustomRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($locked);
            $locked->forceFill(['status' => CustomRequestStatus::Cancelled])->save();
        });
    }

    private function assertPending(CustomRequest $request): void
    {
        if ($request->status !== CustomRequestStatus::Pending) {
            throw new DomainRuleException('Permintaan ini sudah dijawab atau dibatalkan.');
        }
    }
}
