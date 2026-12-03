<?php

namespace Tests\Feature\Seller;

use App\Enums\VerificationStatus;
use App\Models\City;
use App\Models\SellerProfile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'shop_name' => 'Jastip Rina',
            'phone' => '081234567890',
            'city_id' => City::factory()->create()->id,
            'bank_name' => 'BCA',
            'bank_account_no' => '1234567890',
            'bank_account_name' => 'Rina Lubis',
            'bio' => 'Rutin ke Bandung tiap bulan.',
            'selfie' => UploadedFile::fake()->image('selfie.jpg', 600, 800),
            'agree' => '1',
        ], $override);
    }

    public function test_buyer_can_submit_application_and_files_stay_private(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/seller/apply', $this->payload([
            'id_document' => UploadedFile::fake()->image('ktp.jpg'),
        ]))->assertRedirect('/seller/apply');

        $profile = $user->fresh()->sellerProfile;
        $this->assertSame(VerificationStatus::Pending, $profile->verification_status);
        $this->assertStringStartsWith("seller-applications/{$user->id}/", $profile->selfie_path);
        Storage::disk('local')->assertExists($profile->selfie_path);
        Storage::disk('local')->assertExists($profile->id_document_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());
        $this->assertFalse($user->fresh()->isSeller());
    }

    public function test_selfie_is_required_and_must_be_an_image(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/seller/apply', $this->payload(['selfie' => null]))
            ->assertSessionHasErrors('selfie');

        $this->actingAs($user)->post('/seller/apply', $this->payload([
            'selfie' => UploadedFile::fake()->create('shell.php.jpg', 10, 'text/plain'),
        ]))->assertSessionHasErrors('selfie');

        $this->assertNull($user->fresh()->sellerProfile);
    }

    public function test_oversized_selfie_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/seller/apply', $this->payload(['selfie' => UploadedFile::fake()->image('big.jpg')->size(3000)]))
            ->assertSessionHasErrors('selfie');
    }

    public function test_application_closed_when_registration_disabled(): void
    {
        Setting::put('seller_registration_enabled', 0);

        $this->actingAs(User::factory()->create())->get('/seller/apply')->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/seller/apply', $this->payload())->assertForbidden();
    }

    public function test_pending_applicant_sees_status_and_cannot_resubmit(): void
    {
        $user = User::factory()->create();
        SellerProfile::factory()->for($user)->create();

        $this->actingAs($user)->get('/seller/apply')->assertOk()->assertSee('Menunggu Verifikasi');
        $this->actingAs($user)->post('/seller/apply', $this->payload())->assertSessionHas('error');
    }

    public function test_rejected_applicant_can_resubmit(): void
    {
        $user = User::factory()->create();
        $profile = SellerProfile::factory()->for($user)->create();
        $profile->forceFill(['verification_status' => VerificationStatus::Rejected, 'rejection_reason' => 'Foto buram'])->save();

        $this->actingAs($user)->post('/seller/apply', $this->payload())->assertRedirect('/seller/apply');

        $profile->refresh();
        $this->assertSame(VerificationStatus::Pending, $profile->verification_status);
        $this->assertNull($profile->rejection_reason);
        $this->assertSame(1, SellerProfile::where('user_id', $user->id)->count());
    }

    public function test_approved_seller_is_redirected_to_dashboard(): void
    {
        $this->actingAs(User::factory()->seller()->create())->get('/seller/apply')->assertRedirect('/seller');
    }

    public function test_documents_are_only_visible_to_owner_and_admin(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/seller/apply', $this->payload());
        $profile = $owner->fresh()->sellerProfile;
        $url = "/files/seller-applications/{$profile->id}/selfie";

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
        $this->actingAs($owner)->get("/files/seller-applications/{$profile->id}/password")->assertNotFound();
    }
}
