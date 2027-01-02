<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL compatibility helper
 * Handles missing extensions and compatibility issues
 */
class PostgresCompat
{
    /**
     * Initialize PostgreSQL compatibility
     */
    public static function init(): void
    {
        if (config('database.default') !== 'pgsql') {
            return;
        }

        // Try to suppress pg_stat_statements errors
        try {
            DB::connection()->getPdo()->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_SILENT);
        } catch (\Throwable $e) {
            \Log::warning('Could not configure PostgreSQL PDO', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Execute query safely, ignoring extension errors
     */
    public static function safeQuery(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), 'pg_stat_statements')) {
                \Log::warning('PostgreSQL extension error - proceeding anyway', [
                    'error' => $e->getMessage(),
                ]);
                return null;
            }
            throw $e;
        }
    }
}
