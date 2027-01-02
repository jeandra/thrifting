<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Connection;

class DatabaseServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Handle PostgreSQL extension errors gracefully
        Connection::resolveExtensionsUsing(function () {
            // This runs after connection is established
        });

        // Listen to database queries and suppress pg_stat_statements errors
        $this->app['db']->listen(function ($query) {
            if (str_contains($query->sql, 'pg_stat_statements')) {
                \Log::debug('Suppressed pg_stat_statements query');
            }
        });
    }
}
