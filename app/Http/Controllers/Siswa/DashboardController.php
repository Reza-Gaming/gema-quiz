<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $student = Auth::user();
        $semester = Semester::current();
        $studentClassIds = $semester
            ? $student->classEnrollments()->where('semester_id', $semester->id)->pluck('class_id')->all()
            : $student->classes()->pluck('classes.id')->all();

        $now = Carbon::now();

        // 1. Kuis yang tersedia untuk kelas siswa.
        // Kuis yang sudah dikumpulkan tidak ditampilkan lagi di daftar ini;
        // riwayat dan nilainya tetap tersedia di bagian riwayat evaluasi.
        $availableQuizzes = Quiz::whereIn('class_id', $studentClassIds)
            ->when($semester, fn ($query) => $query->where(function ($periodQuery) use ($semester) {
                $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $semester->id))
                    ->orWhere(function ($legacyQuery) use ($semester) {
                        $legacyQuery->whereNull('class_subject_id')
                            ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id));
                    });
            }))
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
        $upcomingQuizzes = Quiz::whereIn('class_id', $studentClassIds)
            ->when($semester, fn ($query) => $query->where(function ($periodQuery) use ($semester) {
                $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $semester->id))
                    ->orWhere(function ($legacyQuery) use ($semester) {
                        $legacyQuery->whereNull('class_subject_id')
                            ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id));
                    });
            }))
            ->where('status', 'published')
            ->where('start_time', '>', $now)
            ->with(['teacher', 'subject', 'schoolClass'])
            ->orderBy('start_time', 'asc')
            ->get();

        // 3. Riwayat pengerjaan attempt siswa
        $myAttempts = QuizAttempt::where('student_id', $student->id)
            ->with(['quiz.subject', 'quiz.schoolClass', 'remedialCode'])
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
