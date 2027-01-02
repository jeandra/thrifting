<?php

namespace App\Database;

use Illuminate\Database\PostgresConnection;
use PDO;

/**
 * Custom PostgreSQL connection that handles missing extensions gracefully
 */
class SafePostgresConnection extends PostgresConnection
{
    /**
     * Execute a query and return a statement
     */
    public function statement($query, $bindings = [])
    {
        return $this->run($query, $bindings, function ($query, $bindings) {
            if ($this->pretending()) {
                return true;
            }

            try {
                $statement = $this->getPdo()->prepare($query);
                $this->bindValues($statement, $this->prepareBindings($bindings));
                return $statement->execute();
            } catch (\PDOException $e) {
                // Suppress pg_stat_statements errors
                if (str_contains($e->getMessage(), 'pg_stat_statements')) {
                    \Log::warning('PostgreSQL extension unavailable', [
                        'query' => $query,
                        'error' => $e->getMessage(),
                    ]);
                    return true;
                }
                throw $e;
            }
        });
    }

    /**
     * Run a query and get all results
     */
    public function select($query, $bindings = [], $useReadPdo = true)
    {
        try {
            return parent::select($query, $bindings, $useReadPdo);
        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), 'pg_stat_statements')) {
                \Log::warning('PostgreSQL extension error in select', [
                    'query' => $query,
                    'error' => $e->getMessage(),
                ]);
                return [];
            }
            throw $e;
        }
    }
}
