<?php

namespace App\Console\Commands;

use App\Models\Address;
use App\Models\User;
use Illuminate\Console\Command;

class CreateTestOrder extends Command
{
    protected $signature = 'debug:create-test-order';

    public function handle(): int
    {
        // Create/get test user
        $user = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
            ]
        );

        // Create address if not exist
        if ($user->addresses()->count() === 0) {
            Address::create([
                'user_id' => $user->id,
                'label' => 'Alamat Rumah',
                'recipient_name' => 'Test User',
                'phone' => '08123456789',
                'line1' => 'Jl. Test No. 123',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'postal_code' => '12345',
                'country' => 'ID',
                'is_default' => true,
            ]);
        }

        $this->line('User: ' . $user->email);
        $this->line('Address: ' . $user->addresses()->first()?->line1);
        $this->info('Test user siap untuk checkout manual di halaman storefront.');
        
        return 0;
    }
}
