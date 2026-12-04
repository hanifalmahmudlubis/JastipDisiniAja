<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_searches_users(): void
    {
        User::factory()->create(['name' => 'Budi Penitip', 'email' => 'budi@contoh.id']);
        User::factory()->create(['name' => 'Sinta Lain']);

        $this->actingAs($this->admin)->get('/admin/users?q=budi')
            ->assertOk()->assertSee('Budi Penitip')->assertDontSee('Sinta Lain');
    }

    public function test_non_admin_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->post("/admin/users/{$this->admin->id}/ban", ['reason' => 'coba-coba'])->assertForbidden();
    }

    public function test_detail_page_shows_user(): void
    {
        $user = User::factory()->seller()->create();

        $this->actingAs($this->admin)->get("/admin/users/{$user->id}")->assertOk()->assertSee($user->email);
    }

    public function test_suspend_logs_user_out_and_is_audited(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/suspend", [
            'until' => now('Asia/Jakarta')->addDays(3)->format('Y-m-d\TH:i'),
            'reason' => 'Spam berulang',
        ])->assertSessionHas('success');

        $user->refresh();
        $this->assertSame(UserStatus::Suspended, $user->status);
        $this->assertTrue($user->suspended_until->isFuture());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.suspended', 'target_id' => $user->id, 'actor_id' => $this->admin->id]);

        $this->flushSession();
        $this->actingAs($user)->get('/orders')->assertRedirect('/login');
    }

    public function test_suspend_validation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/suspend", ['until' => now()->subDay()->toDateTimeString(), 'reason' => ''])
            ->assertSessionHasErrors(['until', 'reason']);
        $this->assertSame(UserStatus::Active, $user->fresh()->status);
    }

    public function test_ban_and_activate(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/ban", ['reason' => 'Penipuan transfer'])->assertSessionHas('success');
        $this->assertSame(UserStatus::Banned, $user->fresh()->status);

        $this->post("/admin/users/{$user->id}/activate")->assertSessionHas('success');
        $this->assertSame(UserStatus::Active, $user->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.activated', 'target_id' => $user->id]);
    }

    public function test_admin_cannot_change_own_account(): void
    {
        $this->actingAs($this->admin)->post("/admin/users/{$this->admin->id}/ban", ['reason' => 'tidak sengaja'])
            ->assertSessionHas('error');
        $this->assertSame(UserStatus::Active, $this->admin->fresh()->status);
    }

    public function test_force_logout_ends_existing_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/orders')->assertOk();

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/force-logout")->assertSessionHas('success');
        $this->assertNotNull($user->fresh()->force_logout_at);

        // Sesi lama user (login sebelum paksa logout) ditolak pada request berikutnya.
        $this->flushSession();
        $this->actingAs($user->fresh())->get('/orders')->assertRedirect('/login');
    }

    public function test_user_can_log_in_again_after_force_logout(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-123']);
        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/force-logout");

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->travel(2)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia-123'])->assertRedirect();
        $this->get('/orders')->assertOk();
    }

    public function test_reset_password_link_is_sent(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/reset-password")->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.password_reset_sent', 'target_id' => $user->id]);
    }

    public function test_change_role_rules(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$user->id}/role", ['role' => 'seller'])->assertSessionHas('error');
        $this->assertSame(UserRole::Buyer, $user->fresh()->role);

        $this->post("/admin/users/{$user->id}/role", ['role' => 'superuser'])->assertSessionHasErrors('role');

        $this->post("/admin/users/{$user->id}/role", ['role' => 'admin'])->assertSessionHas('success');
        $this->assertSame(UserRole::Admin, $user->fresh()->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.role_changed', 'target_id' => $user->id]);
    }
}
