<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_user_with_existing_session_is_logged_out(): void
    {
        $user = User::factory()->suspended(now()->addDays(2))->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHas('error', fn (string $msg) => str_contains($msg, 'ditangguhkan')
                && str_contains($msg, 'Melanggar aturan komunitas'));

        $this->assertGuest();
    }

    public function test_banned_user_cannot_log_in(): void
    {
        $user = User::factory()->banned()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in_until_suspension_ends(): void
    {
        $user = User::factory()->suspended(now()->addDay())->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $user->forceFill(['suspended_until' => now()->subMinute()])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_active_user_passes_through(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/orders');
    }
}
