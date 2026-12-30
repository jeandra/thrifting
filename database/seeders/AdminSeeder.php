<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@thrift.test',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'two_factor_secret' => encrypt(random_bytes(32)),
            'two_factor_recovery_codes' => implode("\n", array_map('bin2hex', str_split(random_bytes(48), 2))),
            'two_factor_confirmed_at' => now(),
        ]);

        echo "Admin created: admin@thrift.test\n";
    }
}
