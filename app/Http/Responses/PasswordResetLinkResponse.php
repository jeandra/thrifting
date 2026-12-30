<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse as SuccessfulContract;

/**
 * Satu respons untuk email terdaftar maupun tidak, supaya keberadaan akun
 * tidak bisa ditebak dari permintaan reset password.
 */
class PasswordResetLinkResponse implements FailedContract, SuccessfulContract
{
    public function __construct(public readonly ?string $status = null) {}

    public function toResponse($request)
    {
        $message = 'Jika email terdaftar, tautan reset password sudah dikirim.';

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message], 200)
            : back()->with('status', $message);
    }
}
