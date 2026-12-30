<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_is_redirected_to_account(): void
    {
        $response = $this->post('/register', [
            'name' => 'Siti',
            'email' => 'siti@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/account');
        $this->assertAuthenticated();
        $user = User::where('email', 'siti@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_registration_rejects_duplicate_email_and_short_password(): void
    {
        User::factory()->create(['email' => 'ada@example.test']);

        $this->post('/register', [
            'name' => 'A', 'email' => 'ada@example.test',
            'password' => '123', 'password_confirmation' => '123',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }
}
