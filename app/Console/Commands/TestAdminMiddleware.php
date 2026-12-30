<?php

namespace App\Console\Commands;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Request;

class TestAdminMiddleware extends Command
{
    protected $signature = 'debug:test-admin-middleware';

    public function handle(): int
    {
        $admin = User::where('email', 'admin@thrift.test')->first();

        if (!$admin) {
            $this->error('Admin not found');
            return 1;
        }

        $this->line('=== Middleware Test ===');
        $this->line('User: ' . $admin->email);
        $this->line('Role: ' . $admin->role);
        $this->line('isAdmin(): ' . ($admin->isAdmin() ? 'true' : 'false'));
        $this->line('2FA Confirmed: ' . ($admin->two_factor_confirmed_at ? 'YES' : 'NO'));
        $this->line('hasEnabledTwoFactorAuthentication(): ' . ($admin->hasEnabledTwoFactorAuthentication() ? 'true' : 'false'));

        return 0;
    }
}
