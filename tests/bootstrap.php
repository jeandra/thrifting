<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

// Tests must never reach the development database. The host environment exports
// DB_DATABASE=thrifting locally and Laravel's env repository never lets .env
// override an existing process variable, so the test database name is forced here.
$_SERVER['DB_DATABASE'] = $_ENV['DB_DATABASE'] = 'thrifting_test';

// Local defaults keep the suite on XAMPP MariaDB. CI exports its own values
// (PostgreSQL), which win because only missing keys are filled in.
$defaults = [
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => '',
];

foreach ($defaults as $key => $value) {
    if (($_SERVER[$key] ?? '') === '') {
        $_SERVER[$key] = $value;
    }
}
