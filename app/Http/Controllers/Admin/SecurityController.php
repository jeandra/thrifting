<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;

class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        $user = $this->admin($request);
        $hasSecret = $user->two_factor_secret !== null;

        return view('admin.security', [
            'user' => $user,
            'confirmed' => $user->hasEnabledTwoFactorAuthentication(),
            'qrCodeSvg' => $hasSecret ? $user->twoFactorQrCodeSvg() : null,
            'manualSecret' => $hasSecret
                ? Fortify::currentEncrypter()->decrypt($user->two_factor_secret)
                : null,
            'recoveryCodes' => $user->hasEnabledTwoFactorAuthentication() ? $user->recoveryCodes() : [],
        ]);
    }

    public function enable(
        Request $request,
        EnableTwoFactorAuthentication $enable,
        AuditLogger $audit,
    ): RedirectResponse {
        $user = $this->admin($request);

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return back()->with('status', '2FA sudah aktif.');
        }

        if ($user->two_factor_secret !== null) {
            return back()->with('status', '2FA sudah diaktifkan. Scan QR code lalu konfirmasi kode 6 digit.');
        }

        $enable($user);

        $audit->record($request->user(), 'admin.2fa_enabled', $user, ['two_factor' => 'enabled'], $request->ip());

        return back()->with('status', '2FA diaktifkan. Scan QR code lalu konfirmasi kode 6 digit.');
    }

    public function confirm(
        Request $request,
        ConfirmTwoFactorAuthentication $confirm,
        AuditLogger $audit,
    ): RedirectResponse {
        $user = $this->admin($request);

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return back()->with('status', '2FA sudah dikonfirmasi.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ]);

        try {
            $confirm($user, (string) $data['code']);
        } catch (ValidationException) {
            throw ValidationException::withMessages([
                'code' => __('Kode verifikasi tidak valid.'),
            ]);
        }

        $audit->record($request->user(), 'admin.2fa_confirmed', $user, ['two_factor' => 'confirmed'], $request->ip());

        return back()->with('status', '2FA berhasil dikonfirmasi.');
    }

    public function regenerateRecoveryCodes(
        Request $request,
        GenerateNewRecoveryCodes $generate,
        AuditLogger $audit,
    ): RedirectResponse {
        $user = $this->admin($request);

        abort_unless($user->hasEnabledTwoFactorAuthentication(), 409);

        $generate($user);

        $audit->record($request->user(), 'admin.2fa_recovery_codes_regenerated', $user, ['two_factor' => 'recovery_codes_regenerated'], $request->ip());

        return back()->with('status', 'Recovery code baru sudah dibuat. Simpan dengan aman.');
    }

    private function admin(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isAdmin(), 403);

        return $user;
    }
}
