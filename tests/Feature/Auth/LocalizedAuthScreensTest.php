<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class LocalizedAuthScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_is_indonesian_and_uses_design_tokens(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('Masuk', $html);
        $this->assertStringContainsString('Lupa password?', $html);
        $this->assertStringNotContainsString('indigo-', $html);
        $this->assertStringNotContainsString('gray-', $html);
    }

    public function test_register_screen_is_indonesian_and_uses_design_tokens(): void
    {
        $html = $this->get('/register')->assertOk()->getContent();

        $this->assertStringContainsString('Daftar', $html);
        $this->assertStringNotContainsString('indigo-', $html);
        $this->assertStringNotContainsString('gray-', $html);
    }

    public function test_profile_screen_uses_design_tokens(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/profile')->assertOk()->getContent();

        $this->assertStringContainsString('Informasi profil', $html);
        $this->assertStringNotContainsString('indigo-', $html);
        $this->assertStringNotContainsString('gray-', $html);
    }

    public function test_validation_messages_are_indonesian(): void
    {
        $this->post('/register', ['name' => 'Rina'])
            ->assertSessionHasErrors(['email' => 'Email wajib diisi.']);
    }

    public function test_submit_button_locks_only_when_form_actually_submits(): void
    {
        $html = Blade::render('<x-button>Simpan</x-button>');

        $this->assertStringContainsString("addEventListener('submit'", $html);
        $this->assertStringNotContainsString('x-on:click="if ($el.form', $html);
    }
}
