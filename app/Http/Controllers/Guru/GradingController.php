<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\EssayGrade;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\StudentAnswer;
use App\Services\QuizGradingService;
use App\Services\AuditLogger;
use App\Services\NotificationService;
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
            ->with(['student', 'violations', 'remedialCode'])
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
     * Endpoint JSON untuk status, kemajuan jawaban, nilai, dan fullscreen siswa secara real-time.
     */
    public function liveData(Quiz $quiz): JsonResponse
    {
        $this->authorizeQuiz($quiz);

        $now = Carbon::now();
        $requiresFullscreen = (bool) $quiz->require_fullscreen;
        $quizQuestions = $quiz->questions()
            ->with('correctOption')
            ->get()
            ->keyBy('id');
        $semesterId = $quiz->classSubject?->semester_id ?? Semester::current()?->id;
        $classStudents = $semesterId
            ? $quiz->schoolClass->enrollments()
                ->where('semester_id', $semesterId)
                ->with('student')
                ->get()
                ->pluck('student')
                ->sortBy('name')
                ->values()
            : $quiz->schoolClass->students()->orderBy('name')->get();
        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->with([
                'violations' => fn ($query) => $query->latest('occurred_at')->take(5),
                'answers.essayGrade',
            ])
            ->orderBy('id')
            ->get()
            ->keyBy('student_id');

        $studentsData = $classStudents->map(function ($student) use ($attempts, $now, $requiresFullscreen, $quiz, $quizQuestions) {
            $attempt = $attempts->get($student->id);

            if (! $attempt) {
                return [
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'username' => $student->username,
                    'attempt_id' => null,
                    'status' => 'not_started',
                    'status_label' => 'Belum Mulai',
                    'is_in_fullscreen' => false,
                    'is_online' => false,
                    'violation_count' => 0,
                    'answered_questions' => 0,
                    'total_questions' => $quizQuestions->count(),
                    'live_score' => null,
                    'needs_essay_grading' => false,
                    'score_label' => 'Belum mulai',
                    'score_note' => null,
                    'last_activity' => null,
                    'latest_violation' => null,
                    'violations' => [],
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

            $answers = $attempt->answers->keyBy('question_id');
            $answeredQuestions = 0;
            $totalMaxMc = 0.0;
            $earnedMc = 0.0;
            $multipleChoiceCount = 0;
            $essayCount = 0;

            foreach ($quizQuestions as $question) {
                $answer = $answers->get($question->id);

                if ($question->isMultipleChoice()) {
                    $multipleChoiceCount++;
                    $totalMaxMc += (float) $question->score_weight;

                    if ($answer?->selected_option_id !== null) {
                        $answeredQuestions++;

                        if ((int) $answer->selected_option_id === $question->correctOption?->id) {
                            $earnedMc += (float) $question->score_weight;
                        }
                    }
                } else {
                    $essayCount++;

                    if ($answer && trim((string) $answer->essay_answer) !== '') {
                        $answeredQuestions++;
                    }
                }
            }

            $hasMc = $multipleChoiceCount > 0 && (int) $quiz->weight_mc > 0;
            $hasEssay = $essayCount > 0 && (int) $quiz->weight_essay > 0;
            $needsEssayGrading = $hasEssay && $quizQuestions
                ->where('type', 'essay')
                ->contains(function ($question) use ($answers) {
                    $answer = $answers->get($question->id);

                    return $answer
                        && trim((string) $answer->essay_answer) !== ''
                        && ! $answer->essayGrade;
                });
            $activeWeight = ($hasMc ? (int) $quiz->weight_mc : 0)
                + ($hasEssay ? (int) $quiz->weight_essay : 0);
            $liveScore = null;
            $scoreLabel = 'Nilai belum tersedia';
            $scoreNote = null;

            if ($attempt->status === 'completed' && $attempt->final_score !== null) {
                $liveScore = (float) $attempt->final_score;
                $scoreLabel = 'Nilai akhir';
            } elseif (in_array($attempt->status, ['submitted', 'grading_pending'], true)) {
                $liveScore = $attempt->mc_score !== null ? (float) $attempt->mc_score : null;
                $scoreLabel = $hasEssay ? 'Nilai sementara PG' : 'Nilai sementara';
                $scoreNote = $hasEssay ? 'Menunggu penilaian esai' : 'Menunggu finalisasi';
            } elseif ($attempt->status === 'in_progress' && $hasMc && $totalMaxMc > 0 && $activeWeight > 0) {
                $mcMaxScore = ((int) $quiz->weight_mc / $activeWeight) * 100;
                $liveScore = round(($earnedMc / $totalMaxMc) * $mcMaxScore, 1);
                $scoreLabel = $hasEssay ? 'Nilai sementara PG' : 'Nilai sementara';
                $scoreNote = $hasEssay ? 'Belum termasuk komponen esai' : 'Berdasarkan jawaban PG saat ini';
            } elseif ($attempt->status === 'in_progress' && $hasEssay) {
                $scoreLabel = 'Menunggu penilaian';
                $scoreNote = 'Nilai esai tersedia setelah dikoreksi guru';
            }

            $latestViolation = $attempt->violations->first();

            return [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'username' => $student->username,
                'attempt_id' => $attempt->id,
                'status' => $attempt->status,
                'status_label' => match ($attempt->status) {
                    'in_progress' => 'Sedang Mengerjakan',
                    'submitted' => 'Telah Dikumpulkan',
                    'grading_pending' => 'Menunggu Penilaian Esai',
                    'completed' => 'Selesai',
                    default => $attempt->status,
                },
                'is_in_fullscreen' => $requiresFullscreen ? (bool) $attempt->is_in_fullscreen : false,
                'is_online' => $isOnline,
                'violation_count' => (int) $attempt->violation_count,
                'answered_questions' => $answeredQuestions,
                'total_questions' => $quizQuestions->count(),
                'live_score' => $liveScore,
                'needs_essay_grading' => $needsEssayGrading,
                'score_label' => $scoreLabel,
                'score_note' => $scoreNote,
                'last_activity' => $lastActivityFormatted,
                'latest_violation' => $latestViolation ? [
                    'type' => $latestViolation->violation_type,
                    'description' => $latestViolation->description,
                    'time' => $latestViolation->occurred_at->format('H:i:s'),
                    'diff' => $latestViolation->occurred_at->diffForHumans(),
                ] : null,
                'violations' => $attempt->violations->map(fn ($v) => [
                    'type' => $v->violation_type,
                    'description' => $v->description,
                    'time' => $v->occurred_at->format('H:i:s'),
                ]),
            ];
        });
        $studentsData = $studentsData->sort(function (array $a, array $b) use ($requiresFullscreen) {
            $aFullscreenAlert = $requiresFullscreen && $a['status'] === 'in_progress' && ! $a['is_in_fullscreen'];
            $bFullscreenAlert = $requiresFullscreen && $b['status'] === 'in_progress' && ! $b['is_in_fullscreen'];
            $aFlagged = $a['violation_count'] > 0 || $aFullscreenAlert;
            $bFlagged = $b['violation_count'] > 0 || $bFullscreenAlert;

            return (($bFlagged ? 1 : 0) <=> ($aFlagged ? 1 : 0))
                ?: (($bFullscreenAlert ? 1 : 0) <=> ($aFullscreenAlert ? 1 : 0))
                ?: ($b['violation_count'] <=> $a['violation_count'])
                ?: strcasecmp($a['student_name'], $b['student_name']);
        })->values();

        $totalStudents = $classStudents->count();
        $inProgressCount = $attempts->where('status', 'in_progress')->count();
        $completedCount = $attempts->whereIn('status', ['submitted', 'grading_pending', 'completed'])->count();
        $violationStudentsCount = $attempts->where('violation_count', '>', 0)->count();
        $outOfFullscreenCount = $requiresFullscreen
            ? $attempts->where('status', 'in_progress')->where('is_in_fullscreen', false)->count()
            : 0;

        return response()->json([
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'status' => $quiz->status,
                'require_fullscreen' => $requiresFullscreen,
            ],
            'summary' => [
                'total_students' => $totalStudents,
                'in_progress' => $inProgressCount,
                'completed' => $completedCount,
                'violation_students_count' => $violationStudentsCount,
                'out_of_fullscreen_count' => $outOfFullscreenCount,
            ],
            'students' => $studentsData,
            'server_time' => $now->format('H:i:s'),
        ]);
    }

    /**
     * Tampilkan form koreksi jawaban esai siswa
     */
    public function showGradeForm(QuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeQuiz($attempt->quiz);

        // Attempt yang masih berjalan belum boleh dinilai karena jawabannya masih berubah.
        if ($attempt->isInProgress()) {
            return redirect()
                ->route('guru.quizzes.attempts.index', $attempt->quiz_id)
                ->with('error', 'Siswa masih mengerjakan ujian ini. Penilaian dapat dilakukan setelah ujian dikumpulkan.');
        }

        $attempt->load([
            'quiz.questions' => function ($q) {
                $q->where('type', 'essay');
            },
            'student',
            'answers.question',
            'answers.essayGrade',
        ]);

        $essayAnswers = $attempt->answers()
            ->whereHas('question', fn ($q) => $q->where('type', 'essay'))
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

        if ($attempt->isInProgress()) {
            return back()->with('error', 'Siswa masih mengerjakan ujian ini. Penilaian dapat dilakukan setelah ujian dikumpulkan.');
        }

        $validated = $request->validate([
            'grades' => ['required', 'array'],
            'grades.*.answer_id' => ['required', 'exists:student_answers,id'],
            'grades.*.score' => ['required', 'numeric', 'min:0'],
            'grades.*.feedback' => ['nullable', 'string'],
            'grades.*.rubric' => ['nullable', 'array'],
            'grades.*.rubric.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($attempt, $validated) {
            foreach ($validated['grades'] as $item) {
                $answer = StudentAnswer::where('quiz_attempt_id', $attempt->id)
                    ->where('id', $item['answer_id'])
                    ->whereHas('question', fn ($query) => $query->where('type', 'essay'))
                    ->firstOrFail();

                // Validasi skor tidak melebihi bobot maksimum soal esai tersebut
                $maxScore = (float) $answer->question->score_weight;
                $score = min((float) $item['score'], $maxScore);
                $rubricScores = null;

                // Jika soal memiliki rubrik terstruktur, hitung skor dari poin kriteria.
                $rubric = $answer->question->rubric;
                if (is_array($rubric) && $rubric !== [] && isset($item['rubric']) && is_array($item['rubric'])) {
                    $rubricScores = [];
                    $score = 0.0;

                    foreach (array_values($rubric) as $index => $criterion) {
                        $maxPoints = (float) ($criterion['points'] ?? 0);
                        $earned = min((float) ($item['rubric'][$index] ?? 0), $maxPoints);
                        $earned = max(0.0, round($earned, 2));

                        $rubricScores[] = [
                            'criterion' => (string) ($criterion['criterion'] ?? ''),
                            'max' => round($maxPoints, 2),
                            'earned' => $earned,
                        ];

                        $score += $earned;
                    }

                    $score = min($score, $maxScore);
                }

                EssayGrade::updateOrCreate(
                    ['student_answer_id' => $answer->id],
                    [
                        'teacher_id' => Auth::id(),
                        'score' => $score,
                        'teacher_feedback' => $item['feedback'] ?? null,
                        'rubric_scores' => $rubricScores,
                        'graded_at' => Carbon::now(),
                    ]
                );

                // Update score_earned di student_answers
                $answer->update([
                    'score_earned' => $score,
                    'is_correct' => ($score > 0),
                ]);
            }

            $attempt->update(['essay_score_override' => null]);

            // Hitung ulang nilai akhir kuis via QuizGradingService (PRD 6.4)
            $this->gradingService->calculateFinalScore($attempt);
        });

        AuditLogger::log(
            'attempt.grade',
            "Menyimpan nilai esai untuk {$attempt->student->name} pada kuis '{$attempt->quiz->title}'.",
            $attempt,
            ['quiz_id' => $attempt->quiz_id, 'student_id' => $attempt->student_id],
        );

        NotificationService::notifyGradesUpdated($attempt->student_id, $attempt->quiz);

        return redirect()->route('guru.quizzes.attempts.index', $attempt->quiz_id)
            ->with('success', "Penilaian esai untuk siswa {$attempt->student->name} berhasil disimpan.");
    }

    public function editScores(QuizAttempt $attempt): View
    {
        $this->authorizeQuiz($attempt->quiz);
        abort_unless($attempt->status === 'completed', 404);

        $attempt->load(['quiz.subject', 'quiz.schoolClass', 'student']);
        $scoreLimits = $this->gradingService->scoreLimitsForQuiz($attempt->quiz);
        $mcScore = min((float) ($attempt->mc_score_override ?? $attempt->mc_score ?? 0), $scoreLimits['mc']);
        $essayScore = min((float) ($attempt->essay_score_override ?? $attempt->essay_score ?? 0), $scoreLimits['essay']);

        return view('guru.grading.edit-scores', compact('attempt', 'scoreLimits', 'mcScore', 'essayScore'));
    }

    public function updateScores(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeQuiz($attempt->quiz);
        abort_unless($attempt->status === 'completed', 404);

        if ($request->input('action') === 'automatic') {
            DB::transaction(function () use ($attempt) {
                $attempt->update([
                    'mc_score_override' => null,
                    'essay_score_override' => null,
                ]);
                $this->gradingService->calculateFinalScore($attempt->fresh());
            });

            AuditLogger::log(
                'attempt.scores_reset',
                "Memulihkan nilai otomatis untuk {$attempt->student->name} pada kuis '{$attempt->quiz->title}'.",
                $attempt,
                ['quiz_id' => $attempt->quiz_id, 'student_id' => $attempt->student_id],
            );

            return redirect()->route('guru.quizzes.attempts.index', $attempt->quiz_id)
                ->with('success', 'Nilai otomatis siswa berhasil dipulihkan.');
        }

        $scoreLimits = $this->gradingService->scoreLimitsForQuiz($attempt->quiz);
        $validated = $request->validate([
            'mc_score' => ['required', 'numeric', 'min:0', 'max:'.number_format($scoreLimits['mc'], 2, '.', '')],
            'essay_score' => ['required', 'numeric', 'min:0', 'max:'.number_format($scoreLimits['essay'], 2, '.', '')],
        ], [
            'mc_score.max' => 'Nilai PG tidak boleh melebihi bobot maksimal komponen.',
            'essay_score.max' => 'Nilai esai tidak boleh melebihi bobot maksimal komponen.',
        ]);

        DB::transaction(function () use ($attempt, $validated) {
            $attempt->update([
                'mc_score_override' => $validated['mc_score'],
                'essay_score_override' => $validated['essay_score'],
            ]);
            $this->gradingService->calculateFinalScore($attempt->fresh());
        });

        AuditLogger::log(
            'attempt.scores_update',
            "Mengubah nilai PG/esai {$attempt->student->name} pada kuis '{$attempt->quiz->title}'.",
            $attempt,
            [
                'quiz_id' => $attempt->quiz_id,
                'student_id' => $attempt->student_id,
                'mc_score' => $validated['mc_score'],
                'essay_score' => $validated['essay_score'],
            ],
        );

        return redirect()->route('guru.quizzes.attempts.index', $attempt->quiz_id)
            ->with('success', "Nilai PG dan esai siswa {$attempt->student->name} berhasil diperbarui.");
    }

    /**
     * Hapus attempt siswa agar guru dapat mengizinkannya mengulang ujian.
     */
    public function resetAttempt(QuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeQuiz($attempt->quiz);

        if ($attempt->isInProgress()) {
            return back()->with('error', 'Attempt yang masih berlangsung tidak dapat direset. Tunggu siswa mengumpulkan ujian atau gunakan batas waktu ujian.');
        }

        $studentName = $attempt->student->name;

        DB::transaction(function () use ($attempt) {
            $answerIds = $attempt->answers()->pluck('id');

            // Hapus eksplisit agar aman di semua driver database.
            EssayGrade::whereIn('student_answer_id', $answerIds)->delete();
            $attempt->answers()->delete();
            $attempt->violations()->delete();
            $attempt->attemptQuestions()->delete();
            $attempt->delete();
        });

        AuditLogger::log(
            'attempt.reset',
            "Mereset attempt ujian {$studentName} pada kuis '{$attempt->quiz->title}'.",
            properties: [
                'quiz_id' => $attempt->quiz_id,
                'student_id' => $attempt->student_id,
                'attempt_id' => $attempt->id,
            ],
        );

        return back()->with(
            'success',
            "Attempt ujian {$studentName} berhasil direset. Siswa dapat mengerjakan ulang ujian ini."
        );
    }

    /**
     * Kumpulkan paksa attempt yang masih berlangsung (mis. siswa tidak responsif).
     */
    public function forceSubmit(QuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeQuiz($attempt->quiz);

        if (! $attempt->isInProgress()) {
            return back()->with('error', 'Hanya pengerjaan yang masih berlangsung yang dapat dikumpulkan paksa.');
        }

        $studentName = $attempt->student->name;

        $attempt->update([
            'submitted_at' => Carbon::now(),
            'status' => 'submitted',
        ]);

        $this->gradingService->gradeMultipleChoice($attempt);
        $this->gradingService->calculateFinalScore($attempt);

        AuditLogger::log(
            'attempt.force_submit',
            "Mengumpulkan paksa ujian {$studentName} pada kuis '{$attempt->quiz->title}'.",
            $attempt,
            ['quiz_id' => $attempt->quiz_id, 'student_id' => $attempt->student_id],
        );

        return back()->with('success', "Ujian {$studentName} berhasil dikumpulkan paksa.");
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
