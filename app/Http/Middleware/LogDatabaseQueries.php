<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class LogDatabaseQueries
{
    public function handle(Request $request, Closure $next): Response
    {
        // Only log in local development, not production
        if (config('app.env') !== 'local') {
            return $next($request);
        }

        if (config('app.debug') === false) {
            return $next($request);
        }

        DB::listen(function (QueryExecuted $query) {
            \Log::debug('DB Query', [
                'sql' => $query->sql,
                'bindings' => $query->bindings,
                'time' => $query->time . 'ms',
            ]);
        });

        return $next($request);
    }
}
