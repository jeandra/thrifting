<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_only_for_existing_email_but_response_is_identical(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ada@example.test']);

        $existing = $this->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->post('/forgot-password', ['email' => 'tidak-ada@example.test']);

        $existing->assertSessionHas('status');
        $unknown->assertSessionHas('status');
        $this->assertSame($existing->getSession()->get('status'), $unknown->getSession()->get('status'));
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ada@example.test']);
        $this->post('/forgot-password', ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'barubaru123',
            'password_confirmation' => 'barubaru123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('barubaru123', $user->fresh()->password));
    }
}
