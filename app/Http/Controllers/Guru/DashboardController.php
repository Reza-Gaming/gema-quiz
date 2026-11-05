<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $teacher = Auth::user();

        $quizzes = Quiz::where('teacher_id', $teacher->id)
            ->with(['subject', 'schoolClass'])
            ->withCount(['questions', 'attempts'])
            ->latest()
            ->get();

        // Cari attempts yang masih butuh penilaian esai (status 'grading_pending')
        $pendingGradingAttempts = QuizAttempt::whereHas('quiz', function ($q) use ($teacher) {
                $q->where('teacher_id', $teacher->id);
            })
            ->where('status', 'grading_pending')
            ->with(['quiz', 'student'])
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'total_quizzes'      => $quizzes->count(),
            'active_quizzes'     => $quizzes->where('status', 'published')->count(),
            'pending_gradings'   => QuizAttempt::whereHas('quiz', fn($q) => $q->where('teacher_id', $teacher->id))->where('status', 'grading_pending')->count(),
            'completed_attempts' => QuizAttempt::whereHas('quiz', fn($q) => $q->where('teacher_id', $teacher->id))->where('status', 'completed')->count(),
        ];

        return view('guru.dashboard', compact('stats', 'quizzes', 'pendingGradingAttempts'));
    }
}

