<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_but_cannot_take_another_users_email(): void
    {
        User::factory()->create(['email' => 'dipakai@example.test']);
        $user = User::factory()->create(['name' => 'Lama', 'email' => 'lama@example.test']);

        $this->actingAs($user)->patch('/account/profile', ['name' => 'Baru', 'email' => 'baru@example.test'])
            ->assertRedirect('/account/profile');
        $this->assertSame('Baru', $user->fresh()->name);
        $this->assertSame('baru@example.test', $user->fresh()->email);

        $this->actingAs($user)->patch('/account/profile', ['name' => 'Baru', 'email' => 'dipakai@example.test'])
            ->assertSessionHasErrors('email');
        $this->assertSame('baru@example.test', $user->fresh()->email);
    }

    public function test_guest_cannot_update_profile(): void
    {
        $this->patch('/account/profile', ['name' => 'X', 'email' => 'x@example.test'])
            ->assertRedirect('/login');
    }
}
