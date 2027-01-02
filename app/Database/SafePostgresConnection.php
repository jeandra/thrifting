<?php

namespace App\Database;

use Illuminate\Database\PostgresConnection;
use PDOException;

/**
 * Custom PostgreSQL connection that handles missing extensions gracefully
 */
class SafePostgresConnection extends PostgresConnection
{
    /**
     * Run a select statement and return all the results.
     */
    public function select($query, $bindings = [], $useReadPdo = true)
    {
        try {
            return parent::select($query, $bindings, $useReadPdo);
        } catch (\Exception $e) {
            if ($this->isPgStatStatementsError($e)) {
                \Log::warning('PostgreSQL extension error suppressed', [
                    'error' => $e->getMessage(),
                    'query' => substr($query, 0, 100),
                ]);
                return [];
            }
            throw $e;
        }
    }

    /**
     * Execute a statement and return the boolean result.
     */
    public function statement($query, $bindings = [])
    {
        try {
            return parent::statement($query, $bindings);
        } catch (\Exception $e) {
            if ($this->isPgStatStatementsError($e)) {
                \Log::warning('PostgreSQL extension error suppressed in statement', [
                    'error' => $e->getMessage(),
                ]);
                return true;
            }
            throw $e;
        }
    }

    /**
     * Check if error is related to pg_stat_statements
     */
    private function isPgStatStatementsError(\Exception $e): bool
    {
        return str_contains($e->getMessage(), 'pg_stat_statements') ||
               str_contains($e->getMessage(), 'pg_is_in_recovery') ||
               str_contains($e->getMessage(), 'pg_database') ||
               str_contains($e->getMessage(), 'SSL error');
    }
}

