<?php

namespace App\Http\Controllers;

use App\Models\LoginBanner;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOGIN_DECAY_SECONDS = 60;

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectUserByRole(Auth::user());
        }

        $banners = LoginBanner::where('is_active', true)
            ->orderBy('order')
            ->get();

        return view('auth.login', compact('banners'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey($request, $credentials['login']);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            AuditLogger::log(
                'auth.login_locked',
                'Percobaan masuk diblokir sementara karena terlalu banyak kegagalan.',
                properties: ['login' => $credentials['login'], 'retry_after' => $seconds],
                userId: null,
            );

            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Login hanya menggunakan username.
        $user = User::query()
            ->where('is_active', true)
            ->where('username', $credentials['login'])
            ->first();

        if ($user !== null && Hash::check($credentials['password'], $user->password)) {
            RateLimiter::clear($throttleKey);

            if ($user->hasTwoFactorEnabled()) {
                Auth::logout();
                $request->session()->put([
                    'two_factor.user_id' => $user->id,
                    'two_factor.remember' => $request->boolean('remember'),
                ]);
                $request->session()->regenerate();

                return redirect()->route('two-factor.challenge');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            AuditLogger::log(
                'auth.login',
                "Pengguna {$user->name} masuk ke sistem.",
                $user,
                ['role' => $user->role],
            );

            return $this->redirectUserByRole($user)
                ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
        }

        RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

        AuditLogger::log(
            'auth.login_failed',
            'Percobaan masuk gagal.',
            properties: ['login' => $credentials['login']],
            userId: $user?->id,
        );

        return back()->withErrors([
            'login' => 'Username atau password tidak sesuai, atau akun Anda non-aktif.',
        ])->onlyInput('login');
    }

    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('two_factor.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verifyTwoFactorChallenge(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('two_factor.user_id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Masukkan kode verifikasi.',
        ]);

        $throttleKey = 'two-factor:'.$userId.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'code' => "Terlalu banyak percobaan verifikasi. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = User::find($userId);

        if ($user === null || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.user_id', 'two_factor.remember']);

            return redirect()->route('login');
        }

        $code = preg_replace('/\s+/', '', $validated['code']) ?? '';
        $isValid = false;

        if (preg_match('/^\d{6}$/', $code)) {
            $isValid = TwoFactorService::verify((string) $user->two_factor_secret, $code);
        } else {
            // Kode pemulihan sekali pakai.
            $hashedCodes = $user->two_factor_recovery_codes ?? [];
            $needle = TwoFactorService::hashRecoveryCode($code);
            $index = array_search($needle, $hashedCodes, true);

            if ($index !== false) {
                unset($hashedCodes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($hashedCodes)])->save();
                $isValid = true;
            }
        }

        if (! $isValid) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

            AuditLogger::log(
                'auth.two_factor_failed',
                'Verifikasi autentikasi dua faktor gagal.',
                $user,
            );

            throw ValidationException::withMessages([
                'code' => 'Kode verifikasi tidak valid. Periksa aplikasi authenticator atau gunakan kode pemulihan.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $request->session()->forget('two_factor.user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        AuditLogger::log(
            'auth.login',
            "Pengguna {$user->name} masuk ke sistem dengan autentikasi dua faktor.",
            $user,
            ['role' => $user->role, 'two_factor' => true],
        );

        return $this->redirectUserByRole($user)
            ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            AuditLogger::log('auth.logout', "Pengguna {$user->name} keluar dari sistem.", $user);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    private function throttleKey(Request $request, string $login): string
    {
        return 'login:'.Str::transliterate(Str::lower($login)).'|'.$request->ip();
    }

    private function redirectUserByRole($user): RedirectResponse
    {
        return match ($user->role) {
            'admin' => redirect()->intended(route('admin.dashboard')),
            'guru'  => redirect()->intended(route('guru.dashboard')),
            'siswa' => redirect()->intended(route('siswa.dashboard')),
            default => redirect()->route('login'),
        };
    }
}
