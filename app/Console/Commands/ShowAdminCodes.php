<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ShowAdminCodes extends Command
{
    protected $signature = 'debug:admin-codes';

    public function handle(): int
    {
        $admin = User::where('email', 'admin@thrift.test')->first();

        if (!$admin) {
            $this->error('Admin user not found');
            return 1;
        }

        $this->line('=== Admin User ===');
        $this->line('Email: ' . $admin->email);
        $this->line('2FA Confirmed: ' . ($admin->two_factor_confirmed_at ? 'YES' : 'NO'));
        
        if ($admin->two_factor_recovery_codes) {
            $this->line('');
            $this->line('=== Recovery Codes ===');
            $codes = explode("\n", $admin->two_factor_recovery_codes);
            foreach ($codes as $code) {
                $this->line($code);
            }
        }

        return 0;
    }
}
