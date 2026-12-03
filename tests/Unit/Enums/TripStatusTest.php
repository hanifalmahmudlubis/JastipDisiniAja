<?php

namespace Tests\Unit\Enums;

use App\Enums\FulfillmentMethod;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class TripStatusTest extends TestCase
{
    public function test_labels_follow_design(): void
    {
        $this->assertSame('Buka', TripStatus::Open->label());
        $this->assertSame('Sedang Belanja', TripStatus::Shopping->label());
        $this->assertSame('Ditutup', TripStatus::Closed->label());
        $this->assertSame('success', TripStatus::Open->color());
        $this->assertSame('danger', TripStatus::Hidden->color());
    }

    public function test_options_returns_value_label_map(): void
    {
        $this->assertSame(
            ['pickup' => 'Ambil di tempat', 'delivery' => 'Dikirim'],
            FulfillmentMethod::options()
        );
    }

    public function test_user_roles(): void
    {
        $this->assertSame(['buyer', 'seller', 'admin'], array_column(UserRole::cases(), 'value'));
    }
}
