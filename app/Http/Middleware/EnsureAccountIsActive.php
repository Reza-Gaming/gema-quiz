<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Putuskan sesi pengguna yang akunnya dinonaktifkan oleh administrator.
     * Pengecekan ini berlaku untuk seluruh halaman web setelah login, bukan
     * hanya halaman dengan middleware role.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Akun Anda telah dinonaktifkan oleh administrator sekolah.']);
        }

        return $next($request);
    }
}
