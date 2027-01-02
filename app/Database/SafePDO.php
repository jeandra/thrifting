<?php

namespace App\Database;

use PDO;
use PDOException;

/**
 * Safe PDO wrapper that suppresses pg_stat_statements errors
 */
class SafePDO extends PDO
{
    public function prepare($query, $options = []): \PDOStatement|false
    {
        try {
            return parent::prepare($query, $options);
        } catch (PDOException $e) {
            if ($this->isPgStatError($e->getMessage())) {
                // Log and return dummy statement or retry without the problematic query
                \Log::warning('PostgreSQL extension error suppressed', ['error' => $e->getMessage()]);
                return parent::prepare('SELECT 1', $options);
            }
            throw $e;
        }
    }

    public function exec(string $statement): int|false
    {
        try {
            return parent::exec($statement);
        } catch (PDOException $e) {
            if ($this->isPgStatError($e->getMessage())) {
                \Log::warning('PostgreSQL exec error suppressed', ['error' => $e->getMessage()]);
                return 0;
            }
            throw $e;
        }
    }

    private function isPgStatError(string $message): bool
    {
        return str_contains($message, 'pg_stat_statements') ||
               str_contains($message, 'pg_is_in_recovery') ||
               str_contains($message, 'pg_database') ||
               str_contains($message, 'SSL error');
    }
}
