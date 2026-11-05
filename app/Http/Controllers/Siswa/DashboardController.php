<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $student = Auth::user();
        $studentClassIds = $student->classes()->pluck('classes.id')->all();

        $now = Carbon::now();

        // 1. Kuis yang tersedia untuk kelas siswa
        $availableQuizzes = Quiz::whereIn('class_id', $studentClassIds)
            ->where('status', 'published')
            ->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now)
            ->with(['teacher', 'subject', 'schoolClass'])
            ->withCount('questions')
            ->orderBy('end_time', 'asc')
            ->get();

        // 2. Kuis mendatang (upcoming)
        $upcomingQuizzes = Quiz::whereIn('class_id', $studentClassIds)
            ->where('status', 'published')
            ->where('start_time', '>', $now)
            ->with(['teacher', 'subject', 'schoolClass'])
            ->orderBy('start_time', 'asc')
            ->get();

        // 3. Riwayat pengerjaan attempt siswa
        $myAttempts = QuizAttempt::where('student_id', $student->id)
            ->with(['quiz.subject', 'quiz.schoolClass'])
            ->latest('started_at')
            ->get();

        $attemptedQuizIds = $myAttempts->pluck('quiz_id')->all();

        return view('siswa.dashboard', compact(
            'student',
            'availableQuizzes',
            'upcomingQuizzes',
            'myAttempts',
            'attemptedQuizIds'
        ));
    }
}

