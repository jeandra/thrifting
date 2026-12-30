<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CheckAdminRole extends Command
{
    protected $signature = 'debug:check-admin-role';

    public function handle(): int
    {
        $admin = User::where('email', 'admin@thrift.test')->first();

        if (!$admin) {
            $this->error('Admin user not found');
            return 1;
        }

        $this->line('=== User Info ===');
        $this->line('ID: ' . $admin->id);
        $this->line('Name: ' . $admin->name);
        $this->line('Email: ' . $admin->email);
        $this->line('Role: ' . ($admin->role ?? 'NULL'));
        $this->line('2FA Confirmed: ' . ($admin->two_factor_confirmed_at ? 'YES' : 'NO'));

        return 0;
    }
}
