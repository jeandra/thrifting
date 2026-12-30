<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_without_two_factor_is_redirected_to_security_setup(): void
    {
        $admin = User::factory()->adminWithoutTwoFactor()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.security.show'));

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertRedirect(route('admin.security.show'));

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [])
            ->assertRedirect(route('admin.security.show'));
    }

    public function test_customer_cannot_open_admin_security(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.security.show'))
            ->assertForbidden();
    }

    public function test_security_page_requires_password_confirmation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.security.show'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_admin_can_confirm_password_and_then_open_security_page(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'rahasia123']);

        $this->actingAs($admin)
            ->get(route('admin.security.show'))
            ->assertRedirect(route('password.confirm'));

        $this->actingAs($admin)
            ->post(route('password.confirm.store'), ['password' => 'rahasia123'])
            ->assertStatus(302);

        $this->actingAs($admin)
            ->get(route('admin.security.show'))
            ->assertOk();
    }

    public function test_admin_can_enable_and_confirm_two_factor(): void
    {
        $admin = User::factory()->adminWithoutTwoFactor()->create();

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->unix()])
            ->post(route('admin.security.enable'))
            ->assertRedirect();

        $admin->refresh();
        $this->assertNotNull($admin->two_factor_secret);
        $this->assertNull($admin->two_factor_confirmed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.2fa_enabled']);

        $secret = Fortify::currentEncrypter()->decrypt($admin->two_factor_secret);

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->unix()])
            ->get(route('admin.security.show'))
            ->assertOk()
            ->assertSee('aria-label="QR code 2FA"', false)
            ->assertSee($secret);

        $code = app(Google2FA::class)->getCurrentOtp($secret);

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->unix()])
            ->post(route('admin.security.confirm'), ['code' => $code])
            ->assertRedirect();

        $this->assertNotNull($admin->fresh()->two_factor_confirmed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.2fa_confirmed']);

        $this->actingAs($admin->fresh())
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_invalid_confirmation_code_keeps_two_factor_unconfirmed(): void
    {
        $admin = User::factory()->adminWithoutTwoFactor()->create();
        $confirmedSession = ['auth.password_confirmed_at' => now()->unix()];

        $this->actingAs($admin)->withSession($confirmedSession)->post(route('admin.security.enable'));

        $this->actingAs($admin)
            ->withSession($confirmedSession)
            ->post(route('admin.security.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertNull($admin->fresh()->two_factor_confirmed_at);
    }

    public function test_confirmed_admin_can_regenerate_recovery_codes(): void
    {
        $admin = User::factory()->admin()->create();
        $before = $admin->recoveryCodes();

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->unix()])
            ->get(route('admin.security.show'))
            ->assertOk()
            ->assertSee($before[0]);

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->unix()])
            ->post(route('admin.security.recovery-codes'))
            ->assertRedirect();

        $this->assertNotSame($before, $admin->fresh()->recoveryCodes());
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.2fa_recovery_codes_regenerated']);
    }

    public function test_admin_with_two_factor_can_access_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            'admin.dashboard',
            'admin.products.index',
            'admin.categories.index',
            'admin.collections.index',
            'admin.orders.index',
            'admin.customers.index',
            'admin.audit-logs.index',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk()->assertSee('noindex,nofollow');
        }
    }
}
