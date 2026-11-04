<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\EssayGrade;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentAnswer;
use App\Services\QuizGradingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GradingController extends Controller
{
    public function __construct(
        protected QuizGradingService $gradingService
    ) {}

    /**
     * Tampilkan daftar attempt/peserta untuk kuis tertentu
     */
    public function index(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $quiz->load(['subject', 'schoolClass']);

        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->with(['student'])
            ->latest('started_at')
            ->paginate(20);

        return view('guru.grading.index', compact('quiz', 'attempts'));
    }

    /**
     * Tampilkan form koreksi jawaban esai siswa
     */
    public function showGradeForm(QuizAttempt $attempt): View
    {
        $this->authorizeQuiz($attempt->quiz);

        $attempt->load([
            'quiz.questions' => function ($q) {
                $q->where('type', 'essay');
            },
            'student',
            'answers.question',
            'answers.essayGrade',
        ]);

        $essayAnswers = $attempt->answers()
            ->whereHas('question', fn($q) => $q->where('type', 'essay'))
            ->with(['question', 'essayGrade'])
            ->get();

        return view('guru.grading.grade', compact('attempt', 'essayAnswers'));
    }

    /**
     * Simpan nilai jawaban esai dari guru dan hitung ulang nilai akhir
     */
    public function saveGrades(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeQuiz($attempt->quiz);

        $validated = $request->validate([
            'grades'             => ['required', 'array'],
            'grades.*.answer_id' => ['required', 'exists:student_answers,id'],
            'grades.*.score'     => ['required', 'numeric', 'min:0'],
            'grades.*.feedback'  => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($attempt, $validated) {
            foreach ($validated['grades'] as $item) {
                $answer = StudentAnswer::where('quiz_attempt_id', $attempt->id)
                    ->where('id', $item['answer_id'])
                    ->firstOrFail();

                // Validasi skor tidak melebihi bobot maksimum soal esai tersebut
                $maxScore = (float) $answer->question->score_weight;
                $score = min((float) $item['score'], $maxScore);

                EssayGrade::updateOrCreate(
                    ['student_answer_id' => $answer->id],
                    [
                        'teacher_id'       => Auth::id(),
                        'score'            => $score,
                        'teacher_feedback' => $item['feedback'] ?? null,
                        'graded_at'        => Carbon::now(),
                    ]
                );

                // Update score_earned di student_answers
                $answer->update([
                    'score_earned' => $score,
                    'is_correct'   => ($score > 0),
                ]);
            }

            // Hitung ulang nilai akhir kuis via QuizGradingService (PRD 6.4)
            $this->gradingService->calculateFinalScore($attempt);
        });

        return redirect()->route('guru.quizzes.attempts.index', $attempt->quiz_id)
            ->with('success', "Penilaian esai untuk siswa {$attempt->student->name} berhasil disimpan.");
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        if (Auth::user()->role === 'admin') {
            return;
        }

        if ($quiz->teacher_id !== Auth::id()) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki kewenangan menilai kuis ini.');
        }
    }
}
