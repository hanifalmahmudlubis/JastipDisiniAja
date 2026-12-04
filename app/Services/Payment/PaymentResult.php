<?php

namespace App\Services\Payment;

use App\Models\Payment;

/**
 * Hasil operasi PaymentGateway (DTO).
 */
final class PaymentResult
{
    /**
     * @param  array<string, string>|null  $instructions  mis. bank, nomor rekening, atas nama (mode manual)
     */
    public function __construct(
        public readonly Payment $payment,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $vaNumber = null,
        public readonly ?array $instructions = null,
    ) {}
}
