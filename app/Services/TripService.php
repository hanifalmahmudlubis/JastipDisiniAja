<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ShippingMethod;
use App\Enums\TripStatus;
use App\Events\TripPublished;
use App\Exceptions\DomainRuleException;
use App\Models\Trip;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Siklus hidup trip (desain §5.7). Satu-satunya tempat yang mengubah `trips.status`.
 */
class TripService
{
    /** Field yang tetap boleh diubah setelah trip punya order. */
    private const EDITABLE_WITH_ORDERS = ['description', 'fee_policy', 'title'];

    /** Status order yang menandakan barang sudah/akan dibeli → trip tidak boleh dibatalkan. */
    private const BLOCKING_CANCEL = [
        OrderStatus::Purchased, OrderStatus::PriceAdjustment, OrderStatus::ReadyForPickup,
        OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Completed, OrderStatus::Disputed,
    ];

    public function __construct(
        private ImageService $images,
        private AuditLogger $audit,
        private OrderStatusService $orderStatus,
    ) {}

    public function create(User $seller, array $data, array $pickupPointIds = [], ?UploadedFile $cover = null): Trip
    {
        return DB::transaction(function () use ($seller, $data, $pickupPointIds, $cover) {
            $trip = new Trip($data);
            $trip->seller_id = $seller->id;
            $trip->status = TripStatus::Draft;
            if ($cover) {
                $trip->cover_path = $this->images->storePublic($cover, 'trip-covers');
            }
            $trip->save();
            $this->syncPickupPoints($trip, $pickupPointIds);

            return $trip;
        });
    }

    /**
     * Bila trip sudah punya order, kota/tanggal/metode terkunci; hanya teks, sampul,
     * dan perpanjangan `close_order_at` yang diterapkan.
     *
     * @return list<string> field yang diabaikan (untuk pesan ke penjual)
     */
    public function update(Trip $trip, array $data, array $pickupPointIds = [], ?UploadedFile $cover = null): array
    {
        $ignored = [];

        if ($this->hasOrders($trip)) {
            $allowed = array_intersect_key($data, array_flip(self::EDITABLE_WITH_ORDERS));
            if (isset($data['close_order_at']) && Carbon::parse($data['close_order_at'], 'UTC')->gt($trip->close_order_at)) {
                $allowed['close_order_at'] = $data['close_order_at'];
            }
            // Field terkunci yang nilainya memang diubah penjual → dilaporkan sebagai diabaikan.
            foreach (array_diff_key($data, $allowed) as $field => $value) {
                if ($this->comparable($trip, $field, $trip->getAttribute($field)) !== $this->comparable($trip, $field, $value)) {
                    $ignored[] = $field;
                }
            }
            $data = $allowed;
            $pickupPointIds = null;
        }

        DB::transaction(function () use ($trip, $data, $pickupPointIds, $cover) {
            $trip->fill($data);
            if ($cover) {
                $this->images->delete($trip->cover_path);
                $trip->cover_path = $this->images->storePublic($cover, 'trip-covers');
            }
            $trip->save();
            if ($pickupPointIds !== null) {
                $this->syncPickupPoints($trip, $pickupPointIds);
            }
        });

        return $ignored;
    }

    /** Normalisasi nilai lama (cast model) & nilai form agar perbandingan "berubah?" akurat. */
    private function comparable(Trip $trip, string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $cast = $trip->getCasts()[$field] ?? null;

        return match (true) {
            $cast === 'date' => Carbon::parse($value)->toDateString(),
            $cast === 'datetime' => Carbon::parse($value, 'UTC')->format('Y-m-d H:i'),
            is_array($value) => json_encode(array_values(array_map('strval', $value))),
            default => (string) $value,
        };
    }

    public function publish(Trip $trip): void
    {
        $this->expectStatus($trip, [TripStatus::Draft], 'Hanya trip draf yang bisa dipublikasikan.');

        if (! $trip->products()->where('status', ProductStatus::Active)->exists()) {
            throw new DomainRuleException('Tambahkan minimal satu produk aktif sebelum mempublikasikan trip.');
        }
        if ($trip->close_order_at->isPast()) {
            throw new DomainRuleException('Waktu tutup order sudah lewat. Ubah dulu waktu tutup order-nya.');
        }
        if (in_array(ShippingMethod::Pickup->value, $trip->shipping_methods ?? [], true)
            && ! $trip->pickupPoints()->where('is_active', true)->exists()) {
            throw new DomainRuleException('Metode ambil di tempat butuh minimal satu titik ambil aktif.');
        }

        $firstPublish = $trip->published_at === null;
        $trip->forceFill(['status' => TripStatus::Open, 'published_at' => $trip->published_at ?? now()])->save();

        // Kabari follower & pelanggan kota hanya pada publikasi pertama (bukan saat dibuka ulang).
        if ($firstPublish) {
            TripPublished::dispatch($trip);
        }
    }

    public function close(Trip $trip): void
    {
        $this->expectStatus($trip, [TripStatus::Open], 'Hanya trip yang sedang buka yang bisa ditutup.');
        $trip->forceFill(['status' => TripStatus::Closed])->save();
    }

    public function reopen(Trip $trip, CarbonInterface $newCloseAt): void
    {
        $this->expectStatus($trip, [TripStatus::Closed], 'Hanya trip yang ditutup yang bisa dibuka lagi.');
        if ($newCloseAt->isPast()) {
            throw new DomainRuleException('Waktu tutup order baru harus di masa depan.');
        }
        if ($newCloseAt->greaterThan(self::latestCloseFor($trip->depart_date))) {
            throw new DomainRuleException('Waktu tutup order paling lambat di hari keberangkatan.');
        }
        $trip->forceFill(['status' => TripStatus::Open, 'close_order_at' => $newCloseAt])->save();
    }

    public function markShopping(Trip $trip): void
    {
        $this->expectStatus($trip, [TripStatus::Open, TripStatus::Closed], 'Trip harus buka atau ditutup sebelum mulai belanja.');
        $trip->forceFill(['status' => TripStatus::Shopping])->save();
    }

    public function markDelivering(Trip $trip): void
    {
        $this->expectStatus($trip, [TripStatus::Shopping], 'Trip harus berstatus sedang belanja dulu.');
        $trip->forceFill(['status' => TripStatus::Delivering])->save();
    }

    public function cancel(Trip $trip, string $reason): void
    {
        $this->expectStatus($trip, [TripStatus::Draft, TripStatus::Open, TripStatus::Closed],
            'Trip yang sudah masuk tahap belanja tidak bisa dibatalkan. Hubungi admin bila ada masalah.');

        if ($trip->orders()->whereIn('status', self::BLOCKING_CANCEL)->exists()) {
            throw new DomainRuleException('Ada pesanan yang barangnya sudah dibeli, jadi trip tidak bisa dibatalkan.');
        }

        DB::transaction(function () use ($trip, $reason) {
            $trip->forceFill(['status' => TripStatus::Cancelled, 'cancel_reason' => $reason])->save();

            // Order aktif ikut diselesaikan (desain §5.7): belum bayar → batal; sudah transfer → refund.
            $note = "Trip dibatalkan penjual: {$reason}";
            foreach ($trip->orders()->whereIn('status', [OrderStatus::PendingPayment, OrderStatus::WaitingVerification, OrderStatus::Paid])->get() as $order) {
                $target = $order->status === OrderStatus::PendingPayment ? OrderStatus::Cancelled : OrderStatus::RefundRequested;
                $this->orderStatus->transition($order, $target, null, $note);
            }
        });
    }

    public function delete(Trip $trip): void
    {
        if ($this->hasOrders($trip)) {
            throw new DomainRuleException('Trip yang sudah punya pesanan tidak bisa dihapus. Batalkan trip-nya saja.');
        }

        $trip->delete();
    }

    public function hide(Trip $trip, User $admin, string $reason): void
    {
        if ($trip->status === TripStatus::Hidden) {
            return;
        }

        $old = $trip->status;
        $trip->forceFill(['status_before_hidden' => $old, 'status' => TripStatus::Hidden])->save();
        $this->audit->log('trip.hidden', $trip, ['status' => $old], ['status' => 'hidden', 'reason' => $reason], $admin);
    }

    public function unhide(Trip $trip, User $admin): void
    {
        if ($trip->status !== TripStatus::Hidden) {
            return;
        }

        $restored = $trip->status_before_hidden ?? TripStatus::Closed;
        $trip->forceFill(['status' => $restored, 'status_before_hidden' => null])->save();
        $this->audit->log('trip.unhidden', $trip, ['status' => 'hidden'], ['status' => $restored], $admin);
    }

    /** Batas tutup order: akhir hari keberangkatan (WIB), dikembalikan dalam UTC (PRD §5.3). */
    public static function latestCloseFor(CarbonInterface|string $departDate): Carbon
    {
        $date = $departDate instanceof CarbonInterface ? $departDate->toDateString() : $departDate;

        return Carbon::parse($date, config('app.display_timezone'))->endOfDay()->utc();
    }

    public function hasOrders(Trip $trip): bool
    {
        return $trip->orders()->exists();
    }

    private function syncPickupPoints(Trip $trip, array $ids): void
    {
        $usesPickup = in_array(ShippingMethod::Pickup->value, $trip->shipping_methods ?? [], true);
        $trip->pickupPoints()->sync($usesPickup ? $ids : []);
    }

    /** @param list<TripStatus> $allowed */
    private function expectStatus(Trip $trip, array $allowed, string $message): void
    {
        if (! in_array($trip->status, $allowed, true)) {
            throw new DomainRuleException($message);
        }
    }
}
