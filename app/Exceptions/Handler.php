<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Database\QueryException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            // Ignore pg_stat_statements errors
            if ($e instanceof QueryException && str_contains($e->getMessage(), 'pg_stat_statements')) {
                return false;
            }
        });

        $this->renderable(function (QueryException $e) {
            // Handle pg_stat_statements gracefully
            if (str_contains($e->getMessage(), 'pg_stat_statements')) {
                \Log::warning('PostgreSQL extension error - ignoring', [
                    'message' => $e->getMessage(),
                ]);
                // Return null to continue normal exception handling
                return null;
            }
        });
    }
}
