<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_admin' => User::where('role', 'admin')->count(),
            'total_guru' => User::where('role', 'guru')->where('is_active', true)->count(),
            'total_siswa' => User::where('role', 'siswa')->count(),
            'total_classes' => SchoolClass::count(),
            'total_subjects' => Subject::count(),
            'total_quizzes' => Quiz::count(),
            'total_attempts' => QuizAttempt::count(),
        ];

        $recentQuizzes = Quiz::with(['teacher', 'subject', 'schoolClass'])
            ->withCount('attempts')
            ->latest()
            ->take(5)
            ->get();

        $recentUsers = User::latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentQuizzes', 'recentUsers'));
    }
}
