<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class DisableAdmin2fa extends Command
{
    protected $signature = 'debug:disable-admin-2fa';

    public function handle(): int
    {
        $admin = User::where('email', 'admin@thrift.test')->first();

        if (!$admin) {
            $this->error('Admin not found');
            return 1;
        }

        $admin->update(['two_factor_confirmed_at' => null]);

        $this->info('Admin 2FA disabled (two_factor_confirmed_at set to NULL)');
        $this->line('Login ke /admin tanpa perlu 2FA challenge');

        return 0;
    }
}
