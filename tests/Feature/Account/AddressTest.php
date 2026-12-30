<?php

namespace Tests\Feature\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Rumah',
            'recipient_name' => 'Siti',
            'phone' => '081234567890',
            'line1' => 'Jl. Merdeka No. 1',
            'line2' => null,
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'postal_code' => '40111',
            'is_default' => false,
        ], $overrides);
    }

    public function test_user_can_create_update_list_and_delete_own_addresses(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', $this->payload())->assertRedirect('/account/addresses');
        $address = $user->addresses()->firstOrFail();
        $this->assertTrue($address->is_default);

        $this->actingAs($user)->post('/account/addresses', $this->payload(['label' => 'Kantor', 'city' => 'Jakarta', 'is_default' => true]))
            ->assertRedirect('/account/addresses');
        $office = $user->addresses()->where('label', 'Kantor')->firstOrFail();
        $this->assertTrue($office->is_default);
        $this->assertFalse($address->fresh()->is_default);

        $this->actingAs($user)->get('/account/addresses')->assertOk()->assertSee('Rumah')->assertSee('Kantor');

        $this->actingAs($user)->patch("/account/addresses/{$address->id}", $this->payload(['city' => 'Bogor']))
            ->assertRedirect('/account/addresses');
        $this->assertSame('Bogor', $address->fresh()->city);

        $this->actingAs($user)->delete("/account/addresses/{$office->id}")->assertRedirect('/account/addresses');
        $this->assertNull($office->fresh());
    }

    public function test_user_cannot_modify_or_delete_another_users_address(): void
    {
        $owner = User::factory()->create();
        $address = Address::factory()->create(['user_id' => $owner->id]);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get('/account/addresses')->assertOk()->assertDontSee($address->recipient_name);
        $this->actingAs($intruder)->get("/account/addresses/{$address->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->patch("/account/addresses/{$address->id}", $this->payload())->assertForbidden();
        $this->actingAs($intruder)->delete("/account/addresses/{$address->id}")->assertForbidden();
        $this->assertNotNull($address->fresh());
    }

    public function test_address_validation_rejects_invalid_payload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', ['recipient_name' => '', 'phone' => '', 'email' => 'bukan-email'])
            ->assertSessionHasErrors(['recipient_name', 'phone', 'line1', 'city', 'province', 'postal_code']);
    }
}
