<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CheckTwoFactorData extends Command
{
    protected $signature = 'debug:check-2fa-data';

    public function handle(): int
    {
        $admin = User::where('email', 'admin@thrift.test')->first();

        $this->line('=== 2FA Data ===');
        $this->line('two_factor_secret: ' . ($admin->two_factor_secret ? 'SET' : 'NULL'));
        $this->line('two_factor_confirmed_at: ' . ($admin->two_factor_confirmed_at ? $admin->two_factor_confirmed_at : 'NULL'));
        $this->line('two_factor_recovery_codes: ' . ($admin->two_factor_recovery_codes ? 'SET' : 'NULL'));

        return 0;
    }
}
