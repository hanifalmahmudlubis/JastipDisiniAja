<?php

namespace App\Http\Controllers\Webhooks;

use App\Contracts\PaymentGateway;
use App\Contracts\ShippingProvider;
use App\Exceptions\IntegrationNotConfiguredException;
use App\Exceptions\InvalidWebhookSignature;
use App\Http\Controllers\Controller;
use App\Models\WebhookLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Webhook pembayaran & pengiriman (PRD §5.13, §9):
 * tanpa CSRF, wajib verifikasi signature (di driver), idempoten, semua masuk webhook_logs.
 * Status TIDAK pernah diambil dari query string redirect.
 */
class WebhookController extends Controller
{
    public function payment(Request $request, string $provider): JsonResponse
    {
        $class = config("payment.drivers.{$provider}");
        abort_if(! $class || $provider === 'manual' || ! class_exists($class), 404);

        return $this->handle($request, 'payment', $provider, fn () => app($class)->handleWebhook($request), PaymentGateway::class);
    }

    public function shipping(Request $request, string $provider): JsonResponse
    {
        $class = config("shipping.drivers.{$provider}");
        abort_if(! $class || $provider === 'manual' || ! class_exists($class), 404);

        return $this->handle($request, 'shipping', $provider, fn () => app($class)->handleWebhook($request), ShippingProvider::class);
    }

    private function handle(Request $request, string $source, string $provider, \Closure $process, string $contract): JsonResponse
    {
        $ref = (string) ($request->input('ref') ?? $request->input('order_id') ?? $request->input('external_id') ?? $request->input('id') ?? '');
        $event = (string) ($request->input('event') ?? $request->input('transaction_status') ?? $request->input('status') ?? '');

        // Idempoten: event yang sama untuk ref yang sama tidak diproses dua kali.
        $duplicate = $ref !== '' && WebhookLog::query()->where('source', $source)->where('provider', $provider)
            ->where('provider_ref', $ref)->where('event', $event)->whereNotNull('processed_at')->exists();

        $log = WebhookLog::query()->create([
            'source' => $source,
            'provider' => $provider,
            'event' => $event ?: null,
            'provider_ref' => $ref ?: null,
            'payload' => $request->except(['signature_key']),
            'signature_valid' => false,
        ]);

        if ($duplicate) {
            $log->update(['signature_valid' => true, 'error' => 'duplikat, diabaikan']);

            return response()->json(['status' => 'duplicate']);
        }

        try {
            $process();
            $log->update(['signature_valid' => true, 'processed_at' => now()]);

            return response()->json(['status' => 'ok']);
        } catch (InvalidWebhookSignature $e) {
            $log->update(['error' => $e->getMessage()]);

            return response()->json(['status' => 'invalid signature'], 403);
        } catch (IntegrationNotConfiguredException $e) {
            $log->update(['signature_valid' => true, 'error' => $e->getMessage()]);

            return response()->json(['status' => 'not configured'], 503);
        }
    }
}
