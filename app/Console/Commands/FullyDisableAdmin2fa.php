<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class FullyDisableAdmin2fa extends Command
{
    protected $signature = 'debug:fully-disable-admin-2fa';

    public function handle(): int
    {
        $admin = User::where('email', 'admin@thrift.test')->first();

        if (!$admin) {
            $this->error('Admin not found');
            return 1;
        }

        $admin->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        $this->info('Admin 2FA fully disabled');

        return 0;
    }
}
