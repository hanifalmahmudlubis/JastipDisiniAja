<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_pending_queue(): void
    {
        $pending = SellerProfile::factory()->create(['shop_name' => 'Toko Antre']);
        SellerProfile::factory()->approved()->create(['shop_name' => 'Toko Lama']);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/seller-applications')
            ->assertOk()
            ->assertSee('Toko Antre')
            ->assertDontSee('Toko Lama');
    }

    public function test_admin_approves_application(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = SellerProfile::factory()->create();

        $this->actingAs($admin)->post("/admin/seller-applications/{$profile->id}/approve")
            ->assertRedirect('/admin/seller-applications');

        $profile->refresh();
        $this->assertSame(VerificationStatus::Approved, $profile->verification_status);
        $this->assertSame($admin->id, $profile->verified_by);
        $this->assertSame(UserRole::Seller, $profile->user->role);
        $this->assertTrue($profile->user->fresh()->isSeller());

        $log = AuditLog::where('action', 'seller.approved')->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($profile->id, $log->target_id);
        $this->assertStringNotContainsString($profile->bank_account_no, json_encode($log->new_values));
    }

    public function test_reject_requires_reason(): void
    {
        $profile = SellerProfile::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/seller-applications/{$profile->id}/reject", ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(VerificationStatus::Pending, $profile->fresh()->verification_status);
    }

    public function test_admin_rejects_with_reason(): void
    {
        $profile = SellerProfile::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/seller-applications/{$profile->id}/reject", ['reason' => 'Foto selfie buram'])
            ->assertRedirect('/admin/seller-applications');

        $profile->refresh();
        $this->assertSame(VerificationStatus::Rejected, $profile->verification_status);
        $this->assertSame('Foto selfie buram', $profile->rejection_reason);
        $this->assertSame(UserRole::Buyer, $profile->user->role);
        $this->assertTrue(AuditLog::where('action', 'seller.rejected')->exists());
    }

    public function test_non_admin_cannot_verify(): void
    {
        $profile = SellerProfile::factory()->create();
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->get('/admin/seller-applications')->assertForbidden();
        $this->actingAs($buyer)->post("/admin/seller-applications/{$profile->id}/approve")->assertForbidden();
        $this->assertSame(VerificationStatus::Pending, $profile->fresh()->verification_status);
    }
}
