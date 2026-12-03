<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // @rupiah($amount) → Rp10.000
        Blade::directive('rupiah', fn (string $expr) => "<?php echo e(\\App\\Support\\Format::rupiah((int) ($expr))); ?>");

        // Rate limit upload (CLAUDE.md §Keamanan): 20 request upload per menit per user.
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
    }
}
