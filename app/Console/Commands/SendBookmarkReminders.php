<?php

namespace App\Console\Commands;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\BookmarkClosingNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Trip yang dibookmark akan tutup < 24 jam → pengingat sekali per user per trip (PRD §5.9).
 */
class SendBookmarkReminders extends Command
{
    protected $signature = 'jastip:bookmark-reminders';

    protected $description = 'Ingatkan pembeli bahwa trip yang dibookmark segera tutup';

    public function handle(): int
    {
        $rows = DB::table('bookmarks')
            ->join('trips', 'trips.id', '=', 'bookmarks.trip_id')
            ->where('trips.status', TripStatus::Open->value)
            ->whereBetween('trips.close_order_at', [now(), now()->addDay()])
            ->whereNull('bookmarks.closing_reminded_at')
            ->whereNull('trips.deleted_at')
            ->select('bookmarks.user_id', 'bookmarks.trip_id')
            ->get();

        foreach ($rows as $row) {
            $updated = DB::table('bookmarks')
                ->where('user_id', $row->user_id)->where('trip_id', $row->trip_id)->whereNull('closing_reminded_at')
                ->update(['closing_reminded_at' => now()]);

            if ($updated) {
                User::find($row->user_id)?->notify(new BookmarkClosingNotification(Trip::find($row->trip_id)));
            }
        }

        $this->info($rows->count().' pengingat dikirim.');

        return self::SUCCESS;
    }
}
