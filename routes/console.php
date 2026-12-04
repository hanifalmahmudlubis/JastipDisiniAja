<?php

use Illuminate\Support\Facades\Schedule;

/*
| Jadwal (desain §5.6). Jalankan `php artisan schedule:work` (dev) atau cron `schedule:run` tiap menit.
*/
Schedule::command('jastip:close-expired-trips')->everyMinute()->withoutOverlapping();
Schedule::command('jastip:cancel-unpaid')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('jastip:bookmark-reminders')->hourly()->withoutOverlapping();
