<?php

namespace Tests\Feature\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_status_cannot_be_mass_assigned_on_user(): void
    {
        $user = User::create([
            'name' => 'Penyusup',
            'email' => 'x@example.test',
            'phone' => '081234567890',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'banned',
        ])->fresh();

        $this->assertSame(UserRole::Buyer, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
    }

    public function test_verification_status_cannot_be_mass_assigned(): void
    {
        $profile = new SellerProfile(['verification_status' => 'approved', 'shop_name' => 'Toko']);

        $this->assertNull($profile->getAttributes()['verification_status'] ?? null);
        $this->assertSame('Toko', $profile->shop_name);
    }

    public function test_order_status_cannot_be_mass_assigned(): void
    {
        $order = new Order(['status' => 'completed', 'note' => 'hai']);

        $this->assertArrayNotHasKey('status', $order->getAttributes());
    }
}
