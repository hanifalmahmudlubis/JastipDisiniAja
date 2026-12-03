<?php

namespace Tests\Feature\Console;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MakeAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_admin_user(): void
    {
        $this->artisan('jastip:make-admin', ['email' => 'admin@jastipku.test', '--name' => 'Admin'])
            ->expectsQuestion('Password admin (min 12 karakter)', 'rahasia-admin-123')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@jastipku.test')->sole();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('rahasia-admin-123', $admin->password));
    }

    public function test_command_rejects_short_password(): void
    {
        $this->artisan('jastip:make-admin', ['email' => 'admin@jastipku.test'])
            ->expectsQuestion('Password admin (min 12 karakter)', 'pendek')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'admin@jastipku.test']);
    }
}
