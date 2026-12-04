<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Exceptions\IntegrationNotConfiguredException;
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
        // Driver pembayaran dipilih dari config; kode lain hanya mengenal interface (PRD §5.13).
        $this->app->bind(PaymentGateway::class, function ($app) {
            $driver = (string) config('payment.driver', 'manual');
            $class = config("payment.drivers.{$driver}");

            if (! $class || ! class_exists($class)) {
                throw new IntegrationNotConfiguredException("Driver pembayaran \"{$driver}\" belum tersedia.");
            }

            return $app->make($class);
        });
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // @rupiah($amount) → Rp10.000
        Blade::directive('rupiah', fn (string $expr) => "<?php echo e(\\App\\Support\\Format::rupiah((int) ($expr))); ?>");

        // Rate limit upload (CLAUDE.md §Keamanan): 20 request upload per menit per user.
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
