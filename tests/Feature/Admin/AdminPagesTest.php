<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard, log, pengaturan & mode maintenance (PRD §5.12). */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_dashboard_shows_counts_and_weekly_orders(): void
    {
        Order::factory()->status(OrderStatus::Paid)->count(3)->create();
        Order::factory()->status(OrderStatus::Completed)->create(['created_at' => now()->subWeeks(20)]);

        $response = $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('Order per minggu')->assertSee('3 order dalam 8 minggu');

        $byStatus = collect($response->viewData('byStatus'))->keyBy(fn ($row) => $row['status']->value);
        $this->assertSame(3, $byStatus['paid']['total']);
        $this->assertSame(3, array_sum(array_column($response->viewData('weekly'), 'total')));
    }

    public function test_dashboard_forbidden_for_non_admin(): void
    {
        $this->actingAs(User::factory()->seller()->create())->get('/admin')->assertForbidden();
        $this->get('/admin')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_audit_log_page_filters_by_action(): void
    {
        AuditLog::create(['action' => 'user.banned', 'actor_id' => $this->admin->id]);
        AuditLog::create(['action' => 'trip.hidden', 'actor_id' => $this->admin->id]);

        $this->actingAs($this->admin)->get('/admin/audit-logs?action=user.banned')
            ->assertOk()->assertSee('user.banned')->assertDontSee('trip.hidden</td>', false);
    }

    public function test_login_log_highlights_many_failures(): void
    {
        foreach (range(1, 6) as $i) {
            LoginAttempt::create(['email' => "korban{$i}@contoh.id", 'ip' => '10.9.8.7', 'success' => false]);
        }
        LoginAttempt::create(['email' => 'aman@contoh.id', 'ip' => '10.0.0.1', 'success' => true]);

        $this->actingAs($this->admin)->get('/admin/login-logs')
            ->assertOk()->assertSee('Banyak login gagal')->assertSee('10.9.8.7')->assertSee('6 gagal, 6 email berbeda');
    }

    public function test_settings_update_is_saved_and_audited(): void
    {
        $payload = $this->validSettings(['payment_due_hours' => 12, 'seller_registration_enabled' => '0']);

        $this->actingAs($this->admin)->put('/admin/settings', $payload)->assertSessionHas('success');

        $this->assertSame(12, Setting::int('payment_due_hours'));
        $this->assertFalse(Setting::bool('seller_registration_enabled', true));
        $log = AuditLog::query()->where('action', 'settings.updated')->first();
        $this->assertSame(12, $log->new_values['payment_due_hours']);
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->validSettings(['payment_due_hours' => 0, 'upload_max_kb' => 'banyak']))
            ->assertSessionHasErrors(['payment_due_hours', 'upload_max_kb']);
    }

    public function test_maintenance_mode_blocks_non_admins_but_not_login_or_admin(): void
    {
        Setting::put('maintenance_mode', 1);

        $this->get('/')->assertStatus(503)->assertSee('pemeliharaan');
        $this->get('/login')->assertOk();
        $this->actingAs(User::factory()->create())->get('/orders')->assertStatus(503);
        $this->actingAs($this->admin)->get('/')->assertOk();
    }

    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'payment_due_hours' => 24, 'auto_confirm_shipped_days' => 7, 'complaint_window_days' => 2,
            'refund_auto_confirm_days' => 3, 'review_window_days' => 30, 'review_edit_days' => 7,
            'upload_max_kb' => 2048, 'chat_rate_per_minute' => 30, 'seller_registration_enabled' => '1', 'maintenance_mode' => '0',
        ], $overrides);
    }
}
