<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\SemesterFilter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $student = Auth::user();
        $semester = SemesterFilter::resolve($request);
        $semesterOptions = SemesterFilter::options();
        $selectedSemesterId = $semester?->id;
        $studentClassIds = $semester
            ? $student->classEnrollments()->where('semester_id', $semester->id)->pluck('class_id')->all()
            : $student->classes()->pluck('classes.id')->all();

        $now = Carbon::now();

        // 1. Kuis yang tersedia untuk kelas siswa.
        // Kuis yang sudah dikumpulkan tidak ditampilkan lagi di daftar ini;
        // riwayat dan nilainya tetap tersedia di bagian riwayat evaluasi.
        $availableQuizzes = SemesterFilter::constrainQuizzes(
            Quiz::whereIn('class_id', $studentClassIds),
            $semester
        )
            ->where('status', 'published')
            ->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now)
            ->whereDoesntHave('attempts', function ($query) use ($student) {
                $query->where('student_id', $student->id)
                    ->whereNotNull('submitted_at');
            })
            ->with(['teacher', 'subject', 'schoolClass'])
            ->withCount('questions')
            ->orderBy('end_time', 'asc')
            ->get();

        // 2. Kuis mendatang (upcoming)
        $upcomingQuizzes = SemesterFilter::constrainQuizzes(
            Quiz::whereIn('class_id', $studentClassIds),
            $semester
        )
            ->where('status', 'published')
            ->where('start_time', '>', $now)
            ->with(['teacher', 'subject', 'schoolClass'])
            ->orderBy('start_time', 'asc')
            ->get();

        // 3. Riwayat pengerjaan attempt siswa pada periode terpilih
        $myAttemptsQuery = QuizAttempt::where('student_id', $student->id)
            ->with(['quiz.subject', 'quiz.schoolClass', 'remedialCode']);
        SemesterFilter::constrainAttempts($myAttemptsQuery, $semester);
        $myAttempts = $myAttemptsQuery
            ->latest('started_at')
            ->get();

        $attemptedQuizIds = $myAttempts->pluck('quiz_id')->all();

        return view('siswa.dashboard', compact(
            'student',
            'availableQuizzes',
            'upcomingQuizzes',
            'myAttempts',
            'attemptedQuizIds',
            'semesterOptions',
            'selectedSemesterId'
        ));
    }
}
