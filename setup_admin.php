<?php
require __DIR__.'/vendor/autoload.php';

use Illuminate\Support\Facades\Hash;
use App\Models\User;

$admin = new User();
$admin->name = 'Admin';
$admin->email = 'admin@thrift.test';
$admin->password = Hash::make('admin123');
$admin->role = 'admin';
$admin->two_factor_secret = random_bytes(32)->base64_encode();
$admin->two_factor_recovery_codes = implode(PHP_EOL, array_map('bin2hex', str_split(random_bytes(48), 2)));
$admin->two_factor_confirmed_at = now();
$admin->save();
echo 'Admin created: ' . $admin->email . PHP_EOL;
echo 'Role: ' . $admin->role . PHP_EOL;
echo '2FA confirmed: ' . ($admin->two_factor_confirmed_at ? 'yes' : 'no') . PHP_EOL;
?>