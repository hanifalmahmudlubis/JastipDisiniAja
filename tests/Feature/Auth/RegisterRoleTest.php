<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_ignores_role_from_payload(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.test',
            'phone' => '081234567890',
            'password' => 'password-kuat-123',
            'password_confirmation' => 'password-kuat-123',
            'role' => 'admin',
            'status' => 'active',
        ])->assertRedirect();

        $this->assertSame(UserRole::Buyer, User::where('email', 'penyusup@example.test')->sole()->role);
    }

    public function test_phone_is_required_and_must_be_indonesian_mobile(): void
    {
        $base = [
            'name' => 'Rina',
            'email' => 'rina@example.test',
            'password' => 'password-kuat-123',
            'password_confirmation' => 'password-kuat-123',
        ];

        $this->post('/register', $base)->assertSessionHasErrors('phone');
        $this->post('/register', $base + ['phone' => '12345'])->assertSessionHasErrors('phone');
        $this->post('/register', $base + ['phone' => '+6281234567890'])->assertSessionHasNoErrors();
    }
}
