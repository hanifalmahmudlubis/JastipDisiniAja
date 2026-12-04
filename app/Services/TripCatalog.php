<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Models\City;
use App\Models\Trip;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pencarian & filter trip publik (PRD §5.3: kota tujuan, tanggal, kategori, urutan).
 */
class TripCatalog
{
    public const SORTS = [
        'closing' => 'Segera tutup',
        'newest' => 'Terbaru',
        'rating' => 'Rating penjual',
    ];

    /** @param array{city?: int|string|null, date?: string|null, category?: int|string|null, q?: string|null, sort?: string|null} $filters */
    public function search(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Trip::query()
            ->where('status', TripStatus::Open)
            ->where('close_order_at', '>', now())
            ->withCardData();

        if ($city = $filters['city'] ?? null) {
            $query->where('destination_city_id', (int) $city);
        }

        if ($date = $filters['date'] ?? null) {
            $query->whereDate('depart_date', '<=', $date)->whereDate('return_date', '>=', $date);
        }

        if ($category = $filters['category'] ?? null) {
            $query->whereHas('products', fn (Builder $q) => $q->visibleToPublic()->where('category_id', (int) $category));
        }

        if ($term = trim((string) ($filters['q'] ?? ''))) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $query->where(fn (Builder $q) => $q
                ->where('title', 'like', $like)
                ->orWhereHas('destinationCity', fn (Builder $c) => $c->where('name', 'like', $like))
                ->orWhereHas('products', fn (Builder $p) => $p->visibleToPublic()->where('name', 'like', $like)));
        }

        match ($filters['sort'] ?? 'closing') {
            'newest' => $query->latest('published_at'),
            'rating' => $query->orderByDesc(
                DB::table('seller_profiles')->select('rating_avg')->whereColumn('seller_profiles.user_id', 'trips.seller_id')->limit(1)
            )->orderBy('close_order_at'),
            default => $query->orderBy('close_order_at'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function closingSoon(int $limit = 6): Collection
    {
        return Trip::query()->where('status', TripStatus::Open)->where('close_order_at', '>', now())
            ->withCardData()->orderBy('close_order_at')->limit($limit)->get();
    }

    public function latest(int $limit = 9): Collection
    {
        return Trip::query()->where('status', TripStatus::Open)->where('close_order_at', '>', now())
            ->withCardData()->latest('published_at')->latest('id')->limit($limit)->get();
    }

    /** Kota tujuan dengan trip buka terbanyak (chip "Kota populer"). */
    public function popularDestinations(int $limit = 8): Collection
    {
        return City::query()
            ->select('cities.id', 'cities.name')
            ->selectRaw('COUNT(trips.id) as open_trips')
            ->join('trips', 'trips.destination_city_id', '=', 'cities.id')
            ->where('trips.status', TripStatus::Open)
            ->whereNull('trips.deleted_at')
            ->groupBy('cities.id', 'cities.name')
            ->orderByRaw('COUNT(trips.id) DESC')
            ->limit($limit)
            ->get();
    }
}
