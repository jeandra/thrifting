<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogRedactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_keys_are_redacted_before_being_stored(): void
    {
        $admin = User::factory()->admin()->create();

        app(AuditLogger::class)->record($admin, 'test.redaction', null, [
            'name' => 'Jaket',
            'status' => 'published',
            'note' => 'aman',
            'password' => 'rahasia',
            'password_confirmation' => 'rahasia',
            'token' => 'abc',
            'snap_token' => 'snap',
            'secret' => 'shh',
            'two_factor_secret' => 'otp',
            'two_factor_recovery_codes' => ['a', 'b'],
            'signature_key' => 'sig',
            'server_key' => 'server',
            'client_key' => 'client',
            'authorization' => 'Bearer x',
            'cvv' => '123',
            'card_number' => '4111111111111111',
            'recovery_codes' => ['c'],
            'nested' => [
                'Name' => 'Nested aman',
                'api_key' => 'key',
                'items' => [
                    ['access_token' => 'tok', 'label' => 'tetap'],
                ],
            ],
        ]);

        $changes = json_decode((string) $this->getDatabase()->table('audit_logs')->value('changes'), true);

        $this->assertSame('Jaket', $changes['name']);
        $this->assertSame('published', $changes['status']);
        $this->assertSame('aman', $changes['note']);
        $this->assertSame('[REDACTED]', $changes['password']);
        $this->assertSame('[REDACTED]', $changes['password_confirmation']);
        $this->assertSame('[REDACTED]', $changes['token']);
        $this->assertSame('[REDACTED]', $changes['snap_token']);
        $this->assertSame('[REDACTED]', $changes['secret']);
        $this->assertSame('[REDACTED]', $changes['two_factor_secret']);
        $this->assertSame('[REDACTED]', $changes['two_factor_recovery_codes']);
        $this->assertSame('[REDACTED]', $changes['signature_key']);
        $this->assertSame('[REDACTED]', $changes['server_key']);
        $this->assertSame('[REDACTED]', $changes['client_key']);
        $this->assertSame('[REDACTED]', $changes['authorization']);
        $this->assertSame('[REDACTED]', $changes['cvv']);
        $this->assertSame('[REDACTED]', $changes['card_number']);
        $this->assertSame('[REDACTED]', $changes['recovery_codes']);
        $this->assertSame('Nested aman', $changes['nested']['Name']);
        $this->assertSame('[REDACTED]', $changes['nested']['api_key']);
        $this->assertSame('[REDACTED]', $changes['nested']['items'][0]['access_token']);
        $this->assertSame('tetap', $changes['nested']['items'][0]['label']);
    }

    private function getDatabase(): ConnectionInterface
    {
        return app('db')->connection();
    }
}
