<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'admin@thrift.test')->first();
if ($user) {
    $user->role = 'admin';
    $user->save();
    echo "Success: User " . $user->email . " role is now admin.\n";
} else {
    echo "Error: User not found.\n";
}
