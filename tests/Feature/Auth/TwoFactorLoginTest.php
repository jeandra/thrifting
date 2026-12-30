<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorLoginTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithConfirmedTwoFactor(): User
    {
        $user = User::factory()->admin()->create([
            'password' => 'rahasia123',
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return $user->fresh();
    }

    private function currentCodeFor(User $user): string
    {
        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

        return app(Google2FA::class)->getCurrentOtp($secret);
    }

    public function test_admin_login_with_confirmed_two_factor_redirects_to_challenge(): void
    {
        $user = $this->adminWithConfirmedTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
    }

    public function test_admin_can_complete_two_factor_challenge_with_totp(): void
    {
        $user = $this->adminWithConfirmedTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123']);

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('Verifikasi dua langkah');

        $this->post(route('two-factor.login.store'), ['code' => $this->currentCodeFor($user)])
            ->assertRedirect('/account');

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_two_factor_code_is_rejected(): void
    {
        $user = $this->adminWithConfirmedTwoFactor();

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123']);

        $this->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_recovery_code_can_be_used_once(): void
    {
        $user = $this->adminWithConfirmedTwoFactor();
        $recoveryCode = $user->recoveryCodes()[0];

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123']);
        $this->post(route('two-factor.login.store'), ['recovery_code' => $recoveryCode])
            ->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);

        $newCodes = $user->fresh()->recoveryCodes();
        $this->assertNotContains($recoveryCode, $newCodes);

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123']);
        $this->post(route('two-factor.login.store'), ['recovery_code' => $recoveryCode])
            ->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_confirm_password_view_is_available(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('password.confirm'))
            ->assertOk()
            ->assertSee('Konfirmasi password');
    }
}
