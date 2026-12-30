<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_open_account_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/account')->assertOk()->assertSee($user->name);
    }
}
