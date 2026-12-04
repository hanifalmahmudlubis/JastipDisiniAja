<?php

use Illuminate\Support\Facades\Schedule;

/*
| Jadwal (desain §5.6). Jalankan `php artisan schedule:work` (dev) atau cron `schedule:run` tiap menit.
*/
Schedule::command('jastip:close-expired-trips')->everyMinute()->withoutOverlapping();
Schedule::command('jastip:cancel-unpaid')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('jastip:bookmark-reminders')->hourly()->withoutOverlapping();
Schedule::command('jastip:auto-confirm-delivered')->hourly()->withoutOverlapping();
Schedule::command('jastip:auto-complete')->hourly()->withoutOverlapping();
Schedule::command('jastip:auto-confirm-refunds')->hourly()->withoutOverlapping();
Schedule::command('jastip:pickup-reminders')->dailyAt('02:00')->timezone('Asia/Jakarta');
Schedule::command('jastip:finish-trips')->dailyAt('03:00')->timezone('Asia/Jakarta');
Schedule::command('jastip:recalculate-seller-stats')->dailyAt('04:00')->timezone('Asia/Jakarta')->withoutOverlapping();
