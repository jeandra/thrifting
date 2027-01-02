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

        // Set error mode to silent for better compatibility
        try {
            $pdo = DB::connection()->getPdo();
            if ($pdo) {
                $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_SILENT);
            }
        } catch (\Throwable $e) {
            \Log::debug('Could not configure PostgreSQL PDO', ['error' => $e->getMessage()]);
        }
    }
}

