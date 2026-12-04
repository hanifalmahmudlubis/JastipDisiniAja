<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function otp(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->fresh()->two_factor_secret));
    }

    public function test_admin_without_2fa_is_sent_to_setup(): void
    {
        $admin = User::factory()->adminWithoutTwoFactor()->create();

        $this->actingAsWithoutTwoFactor($admin)->get('/admin')->assertRedirect('/admin/2fa/setup');
        $this->actingAsWithoutTwoFactor($admin)->get('/admin/users')->assertRedirect('/admin/2fa/setup');
    }

    public function test_admin_enables_2fa_with_valid_code(): void
    {
        $admin = User::factory()->adminWithoutTwoFactor()->create();

        $this->actingAsWithoutTwoFactor($admin)->get('/admin/2fa/setup')->assertOk()->assertSee('<svg', false);
        $this->assertNotNull($admin->fresh()->two_factor_secret);

        $this->post('/admin/2fa/setup', ['code' => $this->otp($admin)])->assertRedirect('/admin/2fa/recovery-codes');

        $this->assertNotNull($admin->fresh()->two_factor_confirmed_at);
        $this->get('/admin')->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.2fa_enabled', 'actor_id' => $admin->id]);
    }

    public function test_wrong_setup_code_does_not_enable_2fa(): void
    {
        $admin = User::factory()->adminWithoutTwoFactor()->create();
        $this->actingAsWithoutTwoFactor($admin)->get('/admin/2fa/setup');

        $this->post('/admin/2fa/setup', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/admin/2fa/setup', ['code' => 'abc'])->assertSessionHasErrors('code');

        $this->assertNull($admin->fresh()->two_factor_confirmed_at);
    }

    public function test_admin_with_2fa_must_pass_challenge_each_session(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAsWithoutTwoFactor($admin)->get('/admin/users')->assertRedirect('/admin/2fa/challenge');
        $this->get('/admin/2fa/challenge')->assertOk();

        $this->post('/admin/2fa/challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->get('/admin')->assertRedirect('/admin/2fa/challenge');

        $this->post('/admin/2fa/challenge', ['code' => $this->otp($admin)])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }

    public function test_recovery_code_works_only_once(): void
    {
        $admin = User::factory()->admin()->create();
        $code = $admin->recoveryCodes()[0];

        $this->actingAsWithoutTwoFactor($admin)->post('/admin/2fa/challenge', ['recovery_code' => $code])->assertRedirect('/admin');
        $this->assertNotContains($code, $admin->fresh()->recoveryCodes());

        $this->flushSession();
        $this->actingAsWithoutTwoFactor($admin->fresh())->post('/admin/2fa/challenge', ['recovery_code' => $code])->assertSessionHasErrors('code');
    }

    public function test_challenge_is_rate_limited(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAsWithoutTwoFactor($admin);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/2fa/challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        }

        $this->post('/admin/2fa/challenge', ['code' => $this->otp($admin)])->assertStatus(429);
    }

    public function test_non_admin_cannot_open_2fa_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/2fa/setup')->assertForbidden();
    }

    public function test_recovery_codes_page_requires_passed_challenge(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAsWithoutTwoFactor($admin)->get('/admin/2fa/recovery-codes')->assertRedirect('/admin/2fa/challenge');
        $this->actingAs($admin)->get('/admin/2fa/recovery-codes')->assertOk()->assertSee($admin->recoveryCodes()[0]);
    }
}
