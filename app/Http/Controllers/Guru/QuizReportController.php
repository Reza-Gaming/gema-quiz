<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class QuizReportController extends Controller
{
    public function recap(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $quiz->load(['subject', 'schoolClass.students']);

        // Ambil semua siswa di kelas sasaran kuis
        $students = $quiz->schoolClass->students()->orderBy('name')->get();

        // Ambil attempt siswa untuk kuis ini
        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->get()
            ->keyBy('student_id');

        // Statistik ringkasan
        $completedAttempts = $attempts->where('status', 'completed');
        $averageFinal = $completedAttempts->avg('final_score');
        $maxFinal = $completedAttempts->max('final_score');
        $minFinal = $completedAttempts->min('final_score');

        return view('guru.quizzes.recap', compact(
            'quiz',
            'students',
            'attempts',
            'averageFinal',
            'maxFinal',
            'minFinal'
        ));
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        if (Auth::user()->role === 'admin') {
            return;
        }

        if ($quiz->teacher_id !== Auth::id()) {
            abort(403, 'Akses Ditolak: Anda bukan pemilik kuis ini.');
        }
    }
}

