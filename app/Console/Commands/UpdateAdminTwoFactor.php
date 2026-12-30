<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UpdateAdminTwoFactor extends Command
{
    protected $signature = 'debug:update-admin-2fa';

    public function handle(): int
    {
        $admin = User::where('email', 'admin@thrift.test')->first();

        if (!$admin) {
            $this->error('Admin not found');
            return 1;
        }

        $admin->update([
            'two_factor_secret' => encrypt(random_bytes(32)),
            'two_factor_recovery_codes' => implode("\n", array_map('bin2hex', str_split(random_bytes(48), 2))),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->info('Admin 2FA updated');
        $this->line('two_factor_secret: SET');
        $this->line('two_factor_confirmed_at: ' . $admin->two_factor_confirmed_at);

        return 0;
    }
}
