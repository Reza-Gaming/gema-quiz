<?php

namespace App\Http\Middleware;

use App\Services\QuizLifecycleService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CloseExpiredQuizzes
{
    /**
     * Tutup kuis kedaluwarsa secara lazy agar status tetap benar meskipun
     * scheduler belum berjalan. Dibatasi sekali per menit agar tidak
     * menulis ke database pada setiap request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null
            && Cache::add('quiz-lifecycle:close-expired', true, now()->addMinute())) {
            app(QuizLifecycleService::class)->closeExpired();
        }

        return $next($request);
    }
}
