<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LockoutResponse as LockoutResponseContract;
use Laravel\Fortify\LoginRateLimiter;

class LockoutResponse implements LockoutResponseContract
{
    public function __construct(protected LoginRateLimiter $limiter) {}

    public function toResponse($request)
    {
        $seconds = $this->limiter->availableIn($request);
        $message = 'Terlalu banyak percobaan masuk. Coba lagi dalam '.ceil($seconds / 60).' menit.';

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message, 'retry_after' => $seconds], 429)
            : back()->withInput($request->only('email'))->withErrors(['email' => $message]);
    }
}
