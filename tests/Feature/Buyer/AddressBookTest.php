<?php

namespace Tests\Feature\Buyer;

use App\Models\Address;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'label' => 'Rumah',
            'recipient_name' => 'Hanif',
            'phone' => '081234567890',
            'province' => 'Sumatera Utara',
            'city_id' => City::factory()->create()->id,
            'district' => 'Medan Baru',
            'postal_code' => '20153',
            'full_address' => 'Jl. Setia Budi No. 10',
        ], $override);
    }

    public function test_first_address_becomes_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/me/addresses', $this->payload())->assertRedirect('/me/addresses');

        $this->assertTrue($user->addresses()->sole()->is_default);
    }

    public function test_only_one_default_address(): void
    {
        $user = User::factory()->create();
        $first = Address::factory()->for($user)->create(['is_default' => true]);
        $second = Address::factory()->for($user)->create();

        $this->actingAs($user)->post("/me/addresses/{$second->id}/default")->assertRedirect();

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
    }

    public function test_cannot_touch_other_users_address(): void
    {
        $address = Address::factory()->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/me/addresses/{$address->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->put("/me/addresses/{$address->id}", $this->payload())->assertForbidden();
        $this->actingAs($intruder)->delete("/me/addresses/{$address->id}")->assertForbidden();
        $this->actingAs($intruder)->get('/me/addresses')->assertDontSee($address->full_address);
    }

    public function test_invalid_phone_and_postal_code_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/me/addresses', $this->payload(['phone' => '123', 'postal_code' => 'abcde']))
            ->assertSessionHasErrors(['phone', 'postal_code']);
    }

    public function test_deleting_default_promotes_another(): void
    {
        $user = User::factory()->create();
        $default = Address::factory()->for($user)->create(['is_default' => true]);
        $other = Address::factory()->for($user)->create();

        $this->actingAs($user)->delete("/me/addresses/{$default->id}")->assertRedirect('/me/addresses');

        $this->assertModelMissing($default);
        $this->assertTrue($other->fresh()->is_default);
    }
}
