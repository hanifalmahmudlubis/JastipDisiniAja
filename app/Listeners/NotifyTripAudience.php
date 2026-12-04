<?php

namespace App\Listeners;

use App\Events\TripPublished;
use App\Models\User;
use App\Notifications\TripPublishedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Trip baru → follower penjual ∪ pelanggan kota tujuan, masing-masing TEPAT SATU notifikasi
 * (PRD §12 acceptance criteria). Penjual sendiri tidak diberi tahu.
 */
class NotifyTripAudience
{
    public function handle(TripPublished $event): void
    {
        $trip = $event->trip;

        $followerIds = DB::table('follows')->where('seller_id', $trip->seller_id)->pluck('follower_id');
        $subscriberIds = DB::table('city_subscriptions')->where('city_id', $trip->destination_city_id)->pluck('user_id');

        $ids = $followerIds->merge($subscriberIds)->unique()->reject(fn ($id) => (int) $id === (int) $trip->seller_id);

        User::query()->whereIn('id', $ids)->chunkById(200, function ($users) use ($trip) {
            Notification::send($users, new TripPublishedNotification($trip));
        });
    }
}
