<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    /**
     * Mulai proses aktivasi 2FA: buat secret baru dan tampilkan untuk dipindai.
     */
    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseTwoFactor(), 403);

        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'Kata sandi saat ini tidak cocok.',
        ]);

        $secret = TwoFactorService::generateSecret();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogger::log('account.two_factor_start', 'Memulai pengaturan autentikasi dua faktor.', $user);

        return redirect()->route('account.edit')->with('two_factor_setup', [
            'secret' => $secret,
            'uri' => TwoFactorService::provisioningUri($secret, $user->username),
        ]);
    }

    /**
     * Konfirmasi kode dari aplikasi authenticator dan aktifkan 2FA.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseTwoFactor(), 403);

        $validated = $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Masukkan kode 6 digit dari aplikasi authenticator.',
        ]);

        if (! $user->two_factor_secret || ! TwoFactorService::verify($user->two_factor_secret, $validated['code'])) {
            return redirect()->route('account.edit')->withErrors([
                'two_factor_code' => 'Kode verifikasi tidak valid. Pastikan waktu perangkat Anda sinkron lalu coba lagi.',
            ]);
        }

        $recoveryCodes = TwoFactorService::generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => collect($recoveryCodes)
                ->map(fn (string $code) => TwoFactorService::hashRecoveryCode($code))
                ->all(),
        ])->save();

        AuditLogger::log('account.two_factor_enabled', 'Mengaktifkan autentikasi dua faktor.', $user);

        return redirect()->route('account.edit')
            ->with('success', 'Autentikasi dua faktor berhasil diaktifkan.')
            ->with('two_factor_recovery_codes', $recoveryCodes);
    }

    /**
     * Nonaktifkan 2FA setelah konfirmasi kata sandi.
     */
    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseTwoFactor(), 403);

        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'Kata sandi saat ini tidak cocok.',
        ]);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogger::log('account.two_factor_disabled', 'Menonaktifkan autentikasi dua faktor.', $user);

        return redirect()->route('account.edit')->with('success', 'Autentikasi dua faktor telah dinonaktifkan.');
    }

    /**
     * Buat ulang kode pemulihan (kode lama tidak berlaku lagi).
     */
    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseTwoFactor(), 403);

        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'Kata sandi saat ini tidak cocok.',
        ]);

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('account.edit')->with('error', 'Aktifkan autentikasi dua faktor terlebih dahulu.');
        }

        $recoveryCodes = TwoFactorService::generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => collect($recoveryCodes)
                ->map(fn (string $code) => TwoFactorService::hashRecoveryCode($code))
                ->all(),
        ])->save();

        AuditLogger::log('account.two_factor_recovery', 'Membuat ulang kode pemulihan 2FA.', $user);

        return redirect()->route('account.edit')
            ->with('success', 'Kode pemulihan baru berhasil dibuat. Simpan sekarang, kode lama sudah tidak berlaku.')
            ->with('two_factor_recovery_codes', $recoveryCodes);
    }
}
