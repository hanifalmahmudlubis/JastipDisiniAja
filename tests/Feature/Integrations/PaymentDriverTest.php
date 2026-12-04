<?php

namespace Tests\Feature\Integrations;

use App\Contracts\PaymentGateway;
use App\Services\Payment\ManualPaymentGateway;
use Tests\TestCase;

class PaymentDriverTest extends TestCase
{
    public function test_manual_driver_is_bound_by_default(): void
    {
        config(['payment.driver' => 'manual']);

        $this->assertInstanceOf(ManualPaymentGateway::class, app(PaymentGateway::class));
        $this->assertFalse(app(PaymentGateway::class)->supportsAutoVerification());
    }
}
