<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\EssayGrade;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentAnswer;
use App\Services\QuizGradingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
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
            ->with(['student', 'violations'])
            ->latest('started_at')
            ->paginate(20);

        return view('guru.grading.index', compact('quiz', 'attempts'));
    }

    /**
     * Halaman Live Monitoring Ujian untuk Guru
     */
    public function liveMonitoring(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $quiz->load(['subject', 'schoolClass']);

        return view('guru.grading.live', compact('quiz'));
    }

    /**
     * Endpoint API JSON untuk data pemantauan real-time status & fullscreen siswa
     */
    public function liveData(Quiz $quiz): JsonResponse
    {
        $this->authorizeQuiz($quiz);

        $now = Carbon::now();
        $classStudents = $quiz->schoolClass->students()->orderBy('name')->get();
        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->with(['violations' => fn($q) => $q->latest('occurred_at')->take(5)])
            ->get()
            ->keyBy('student_id');

        $studentsData = $classStudents->map(function ($student) use ($attempts, $now) {
            $attempt = $attempts->get($student->id);

            if (!$attempt) {
                return [
                    'student_id'       => $student->id,
                    'student_name'     => $student->name,
                    'username'         => $student->username,
                    'attempt_id'       => null,
                    'status'           => 'not_started',
                    'status_label'     => 'Belum Mulai',
                    'is_in_fullscreen' => false,
                    'is_online'        => false,
                    'violation_count'  => 0,
                    'last_activity'    => null,
                    'latest_violation' => null,
                    'violations'       => [],
                ];
            }

            // Siswa dianggap online aktif jika last_activity_at dalam 25 detik terakhir
            $isOnline = false;
            $lastActivityFormatted = null;
            if ($attempt->last_activity_at) {
                $diffSec = $attempt->last_activity_at->diffInSeconds($now);
                $isOnline = ($diffSec <= 25) && ($attempt->status === 'in_progress');
                $lastActivityFormatted = $attempt->last_activity_at->diffForHumans();
            }

            $latestViolation = $attempt->violations->first();

            return [
                'student_id'       => $student->id,
                'student_name'     => $student->name,
                'username'         => $student->username,
                'attempt_id'       => $attempt->id,
                'status'           => $attempt->status,
                'status_label'     => match ($attempt->status) {
                    'in_progress'     => 'Sedang Mengerjakan',
                    'submitted'       => 'Telah Dikumpulkan',
                    'grading_pending' => 'Menunggu Penilaian Esai',
                    'completed'       => 'Selesai',
                    default           => $attempt->status,
                },
                'is_in_fullscreen' => (bool) $attempt->is_in_fullscreen,
                'is_online'        => $isOnline,
                'violation_count'  => (int) $attempt->violation_count,
                'last_activity'    => $lastActivityFormatted,
                'latest_violation' => $latestViolation ? [
                    'type'        => $latestViolation->violation_type,
                    'description' => $latestViolation->description,
                    'time'        => $latestViolation->occurred_at->format('H:i:s'),
                    'diff'        => $latestViolation->occurred_at->diffForHumans(),
                ] : null,
                'violations'       => $attempt->violations->map(fn($v) => [
                    'type'        => $v->violation_type,
                    'description' => $v->description,
                    'time'        => $v->occurred_at->format('H:i:s'),
                ]),
            ];
        });

        $totalStudents = $classStudents->count();
        $inProgressCount = $attempts->where('status', 'in_progress')->count();
        $completedCount = $attempts->whereIn('status', ['submitted', 'grading_pending', 'completed'])->count();
        $violationStudentsCount = $attempts->where('violation_count', '>', 0)->count();
        $outOfFullscreenCount = $attempts->where('status', 'in_progress')->where('is_in_fullscreen', false)->count();

        return response()->json([
            'quiz' => [
                'id'     => $quiz->id,
                'title'  => $quiz->title,
                'status' => $quiz->status,
            ],
            'summary' => [
                'total_students'           => $totalStudents,
                'in_progress'              => $inProgressCount,
                'completed'                => $completedCount,
                'violation_students_count' => $violationStudentsCount,
                'out_of_fullscreen_count'  => $outOfFullscreenCount,
            ],
            'students' => $studentsData,
            'server_time' => $now->format('H:i:s'),
        ]);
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

