<?php

namespace Tests\Feature\Auth;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginAttemptTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_logins_are_recorded_and_throttled_after_five(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah-'.$i]);
        }

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
        $this->assertGuest();
        $this->assertSame(5, LoginAttempt::where('email', $user->email)->where('success', false)->count());
    }

    public function test_password_spraying_across_emails_is_throttled_per_ip(): void
    {
        $victim = User::factory()->create();

        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', ['email' => "orang{$i}@example.test", 'password' => 'tebakan']);
        }

        $this->post('/login', ['email' => $victim->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
    }

    public function test_successful_login_is_recorded_without_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $attempt = LoginAttempt::where('email', $user->email)->sole();
        $this->assertTrue($attempt->success);
        $this->assertNotNull($attempt->ip);
        $this->assertFalse(Schema::hasColumn('login_attempts', 'password'));
        $this->assertStringNotContainsString('password', json_encode($attempt->toArray()));
    }
}
