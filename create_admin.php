<?php
/*
 * Simple admin user creation script
 * This bootstraps Laravel and creates an admin user
 */

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$user = User::create([
    'name' => 'Admin',
    'email' => 'admin@thrift.test',
    'password' => Hash::make('admin123'),
    'role' => 'admin',
]);

echo 'Admin user created: ' . $user->email . PHP_EOL;
echo 'Role: ' . $user->role . PHP_EOL;
echo 'Password: admin123' . PHP_EOL;
?>