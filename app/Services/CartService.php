<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Exceptions\DomainRuleException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Keranjang disimpan di DB, dikelompokkan per trip (desain §5.9). Kuota final dicek ulang saat checkout.
 */
class CartService
{
    public function add(User $buyer, Product $product, int $qty, ?string $variant = null, ?string $note = null): CartItem
    {
        $product->loadMissing('trip');
        $variant = $this->normalizeVariant($product, $variant);
        $this->assertCanBuy($buyer, $product);

        $item = CartItem::query()->firstOrNew([
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'variant' => $variant,
        ]);

        $newQty = ($item->exists ? $item->qty : 0) + $qty;
        $this->assertQuantity($product, $newQty);

        $item->forceFill([
            'user_id' => $buyer->id,
            'trip_id' => $product->trip_id,
            'qty' => $newQty,
            'note' => $note ?? $item->note,
        ])->save();

        return $item;
    }

    public function update(CartItem $item, int $qty): CartItem
    {
        $product = $item->product()->withTrashed()->first();
        if (! $product || $product->trashed() || $product->status !== ProductStatus::Active) {
            throw new DomainRuleException('Barang ini sudah tidak tersedia. Hapus dari keranjang.');
        }

        $this->assertQuantity($product, $qty);
        $item->update(['qty' => $qty]);

        return $item;
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function count(User $buyer): int
    {
        return (int) $buyer->cartItems()->sum('qty');
    }

    /** @return Collection<int, array{trip: Trip, items: Collection<int, CartItem>, subtotal: int, fees: int, issues: list<string>}> */
    public function groupedByTrip(User $buyer): Collection
    {
        $items = $buyer->cartItems()
            ->with(['product' => fn ($q) => $q->withTrashed()->with('images'), 'trip' => fn ($q) => $q->withTrashed()->with(['originCity', 'destinationCity', 'seller.sellerProfile'])])
            ->latest()
            ->get();

        return $items->groupBy('trip_id')->map(function (Collection $group) use ($buyer) {
            $trip = $group->first()->trip;

            return [
                'trip' => $trip,
                'items' => $group,
                'subtotal' => (int) $group->sum(fn (CartItem $i) => $i->product->estimated_price * $i->qty),
                'fees' => (int) $group->sum(fn (CartItem $i) => $i->product->jastip_fee * $i->qty),
                'issues' => $this->issuesFor($buyer, $trip, $group),
            ];
        })->values();
    }

    /** @return list<string> masalah yang menghalangi checkout trip ini */
    public function issues(User $buyer, Trip $trip): array
    {
        $group = $buyer->cartItems()->where('trip_id', $trip->id)->with(['product' => fn ($q) => $q->withTrashed()])->get();

        return $this->issuesFor($buyer, $trip, $group);
    }

    /** @param Collection<int, CartItem> $items */
    private function issuesFor(User $buyer, ?Trip $trip, Collection $items): array
    {
        $issues = [];

        if (! $trip || $trip->trashed() || ! $trip->isOpenForOrders()) {
            $issues[] = 'Trip sudah ditutup, pesanan baru tidak bisa dibuat.';
        }

        foreach ($items as $item) {
            $product = $item->product;
            if (! $product || $product->trashed() || $product->status !== ProductStatus::Active) {
                $issues[] = "\"{$item->product?->name}\" sudah tidak tersedia.";
            } elseif ($item->qty > $product->remainingQuota()) {
                $issues[] = $product->remainingQuota() === 0
                    ? "Kuota \"{$product->name}\" habis."
                    : "Sisa kuota \"{$product->name}\" tinggal {$product->remainingQuota()}.";
            }
        }

        return $issues;
    }

    private function assertCanBuy(User $buyer, Product $product): void
    {
        if (! $buyer->isBuyer()) {
            throw new DomainRuleException('Akun penjual atau admin tidak bisa memesan jastip. Gunakan akun pembeli.');
        }
        if ($product->trip->seller_id === $buyer->id) {
            throw new DomainRuleException('Kamu tidak bisa menitip barang di trip milikmu sendiri.');
        }
        if (! $product->trip->isOpenForOrders()) {
            throw new DomainRuleException('Trip ini sudah tidak menerima pesanan.');
        }
        if ($product->status !== ProductStatus::Active || ($product->is_custom && $product->custom_for_user_id !== $buyer->id)) {
            throw new DomainRuleException('Produk ini sedang tidak tersedia.');
        }
    }

    private function assertQuantity(Product $product, int $qty): void
    {
        if ($qty < 1) {
            throw new DomainRuleException('Jumlah minimal 1.');
        }
        if ($qty > $product->remainingQuota()) {
            throw new DomainRuleException($product->remainingQuota() === 0
                ? 'Kuota produk ini sudah habis.'
                : "Sisa kuota tinggal {$product->remainingQuota()}.");
        }
    }

    private function normalizeVariant(Product $product, ?string $variant): string
    {
        $options = $product->variantOptions();
        $variant = trim((string) $variant);

        if ($options === []) {
            return '';
        }
        if ($variant === '') {
            throw new DomainRuleException('Pilih varian dulu.');
        }
        if (! in_array($variant, $options, true)) {
            throw new DomainRuleException('Varian tidak tersedia.');
        }

        return $variant;
    }
}
