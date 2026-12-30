<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GetAdminRecoveryCodes extends Command
{
    protected $signature = 'debug:get-admin-recovery-codes';

    public function handle(): int
    {
        $admin = User::where('email', 'admin@thrift.test')->first();

        if (!$admin || !$admin->two_factor_recovery_codes) {
            $this->error('Admin atau recovery codes tidak ditemukan');
            return 1;
        }

        $this->line('=== Recovery Codes (encrypted, perlu decrypt) ===');
        $this->line('Raw value: ' . substr($admin->two_factor_recovery_codes, 0, 50) . '...');
        
        // Try decrypt
        try {
            $decrypted = decrypt($admin->two_factor_recovery_codes);
            $this->line('');
            $this->line('=== Decrypted Recovery Codes ===');
            foreach (explode("\n", $decrypted) as $code) {
                if (trim($code)) {
                    $this->line($code);
                }
            }
        } catch (\Exception $e) {
            $this->error('Tidak bisa decrypt: ' . $e->getMessage());
        }

        return 0;
    }
}
