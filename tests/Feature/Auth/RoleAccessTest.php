<?php

namespace Tests\Feature\Auth;

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_cannot_open_admin_or_seller_area(): void
    {
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->get('/admin')->assertForbidden();
        $this->actingAs($buyer)->get('/seller')->assertForbidden();
    }

    public function test_seller_can_open_seller_dashboard_but_not_admin(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)->get('/seller')->assertOk()->assertSee('Perlu tindakan sekarang');
        $this->actingAs($seller)->get('/admin')->assertForbidden();
    }

    public function test_seller_role_with_pending_profile_is_not_a_seller_yet(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'seller'])->save();
        SellerProfile::factory()->for($user)->create(); // pending

        $this->actingAs($user)->get('/seller')->assertForbidden();
    }

    public function test_admin_can_open_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Dashboard Admin');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/seller')->assertRedirect('/login');
    }
}
