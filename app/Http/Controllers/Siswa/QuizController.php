<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\AttemptViolation;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\StudentAnswer;
use App\Services\FisherYatesService;
use App\Services\QuizGradingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function __construct(
        protected FisherYatesService $fisherYatesService,
        protected QuizGradingService $gradingService
    ) {}

    /**
     * Halaman instruksi & konfirmasi kuis sebelum siswa memulai
     */
    public function show(Quiz $quiz): View|RedirectResponse
    {
        $this->authorizeAccess($quiz);

        $student = Auth::user();
        $existingAttempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if ($existingAttempt && $existingAttempt->isSubmitted()) {
            return redirect()->route('siswa.attempts.result', $existingAttempt);
        }

        return view('siswa.quiz.show', compact('quiz', 'existingAttempt'));
    }

    /**
     * Memulai kuis baru: inisialisasi attempt dan acak Fisher-Yates
     */
    public function start(Quiz $quiz): RedirectResponse
    {
        $this->authorizeAccess($quiz);

        $student = Auth::user();

        if (! $quiz->questions()->exists()) {
            return back()->with('error', 'Kuis ini belum memiliki butir soal. Hubungi guru pengampu untuk melengkapi soal terlebih dahulu.');
        }

        // Cek jika sudah pernah ada attempt
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if ($attempt) {
            if ($attempt->isSubmitted()) {
                return redirect()->route('siswa.attempts.result', $attempt)
                    ->with('error', 'Anda sudah mengumpulkan kuis ini dan tidak dapat mengulang.');
            }

            // Jika masih in_progress, lanjutkan attempt yang sama
            return redirect()->route('siswa.attempts.take', $attempt);
        }

        // Buat attempt baru
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'started_at' => Carbon::now(),
            'status' => 'in_progress',
            'is_in_fullscreen' => (bool) $quiz->require_fullscreen,
            'violation_count' => 0,
            'last_activity_at' => Carbon::now(),
        ]);

        // Inisialisasi urutan soal acak Fisher-Yates (PRD Bagian 6.1 & FR-07)
        $this->fisherYatesService->initializeAttemptQuestions($attempt);

        return redirect()->route('siswa.attempts.take', $attempt);
    }

    /**
     * Halaman lembar pengerjaan kuis (distraction-free UI, timer, navigasi soal)
     */
    public function take(QuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeAttempt($attempt);

        if ($attempt->isSubmitted()) {
            return redirect()->route('siswa.attempts.result', $attempt);
        }

        // Periksa apakah waktu pengerjaan telah habis
        $remainingSeconds = $attempt->remainingSeconds();
        if ($remainingSeconds <= 0) {
            $this->finalizeSubmission($attempt);

            return redirect()->route('siswa.attempts.result', $attempt)
                ->with('error', 'Waktu ujian telah habis. Jawaban Anda telah dikumpulkan otomatis oleh sistem.');
        }

        // Ambil urutan soal yang sudah diacak Fisher-Yates untuk attempt ini
        $attemptQuestions = $attempt->attemptQuestions()
            ->with(['question.options'])
            ->orderBy('display_order', 'asc')
            ->get();

        // Pisahkan tampilan soal PG dan esai: PG dikerjakan lebih dulu,
        // lalu esai. Urutan acak di dalam masing-masing jenis tetap dipertahankan.
        $attemptQuestions = $attemptQuestions
            ->sortBy(fn ($attemptQuestion) => $attemptQuestion->question->isMultipleChoice() ? 0 : 1)
            ->values();

        // Sembunyikan properti is_correct dari objek opsi demi keamanan (PRD Bagian 8 & 15)
        // sekaligus susun urutan opsi sesuai attempt (fitur acak pilihan jawaban).
        $displayOptions = [];

        foreach ($attemptQuestions as $aq) {
            if (! $aq->question || ! $aq->question->options) {
                continue;
            }

            $aq->question->options->makeHidden(['is_correct']);

            if (! $aq->question->isMultipleChoice()) {
                continue;
            }

            $options = $aq->question->options->values();
            $storedOrder = $aq->option_order;

            if (is_array($storedOrder) && $storedOrder !== []) {
                $optionsById = $options->keyBy('id');

                $ordered = collect($storedOrder)
                    ->map(fn ($optionId) => $optionsById->get((int) $optionId))
                    ->filter()
                    ->values();

                // Opsi baru yang belum tercatat tetap ditampilkan di akhir.
                foreach ($options as $option) {
                    if (! $ordered->contains('id', $option->id)) {
                        $ordered->push($option);
                    }
                }

                $options = $ordered;
            }

            $displayOptions[$aq->question_id] = $options;
        }

        // Ambil jawaban yang telah disimpan sebelumnya
        $savedAnswers = $attempt->answers()
            ->get()
            ->keyBy('question_id');

        $requireFullscreen = (bool) $attempt->quiz->require_fullscreen;
        $maxViolations = (int) $attempt->quiz->max_violations;

        return view('siswa.quiz.take', compact(
            'attempt',
            'attemptQuestions',
            'savedAnswers',
            'remainingSeconds',
            'displayOptions',
            'requireFullscreen',
            'maxViolations'
        ));
    }

    /**
     * Simpan jawaban sementara (Auto-save via AJAX atau Form Submit)
     */
    public function saveAnswer(Request $request, QuizAttempt $attempt): JsonResponse|RedirectResponse
    {
        $this->authorizeAttempt($attempt);

        if ($attempt->isSubmitted()) {
            return $this->closedAttemptResponse($request, $attempt);
        }

        // Jangan menerima jawaban baru setelah waktu pengerjaan habis.
        if ($this->finalizeIfExpired($attempt)) {
            return $this->closedAttemptResponse($request, $attempt, true);
        }

        $validated = $request->validate([
            'question_id' => ['required', 'integer'],
            'selected_option_id' => ['nullable', 'integer'],
            'essay_answer' => ['nullable', 'string'],
        ]);

        // Pastikan soal benar-benar termasuk dalam paket ujian attempt ini.
        $attemptQuestion = $attempt->attemptQuestions()
            ->where('question_id', $validated['question_id'])
            ->with('question.options')
            ->first();

        if (! $attemptQuestion || ! $attemptQuestion->question) {
            return $this->invalidAnswerResponse(
                $request,
                'Soal tidak termasuk dalam paket ujian Anda.'
            );
        }

        $question = $attemptQuestion->question;
        $selectedOptionId = $validated['selected_option_id'] ?? null;
        $essayAnswer = $validated['essay_answer'] ?? null;

        if ($question->isMultipleChoice()) {
            // Opsi yang dipilih harus milik soal tersebut.
            if ($selectedOptionId !== null && ! $question->options->contains('id', (int) $selectedOptionId)) {
                return $this->invalidAnswerResponse(
                    $request,
                    'Pilihan jawaban tidak sesuai dengan soal yang dikerjakan.'
                );
            }

            $essayAnswer = null;
        } else {
            // Soal esai tidak memiliki pilihan jawaban.
            $selectedOptionId = null;
        }

        StudentAnswer::updateOrCreate(
            [
                'quiz_attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ],
            [
                'selected_option_id' => $selectedOptionId,
                'essay_answer' => $essayAnswer,
            ]
        );

        $attempt->update(['last_activity_at' => Carbon::now()]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jawaban berhasil disimpan otomatis.',
            ]);
        }

        return back()->with('success', 'Jawaban berhasil disimpan.');
    }

    /**
     * Catat pelanggaran siswa (keluar fullscreen atau pindah tab)
     */
    public function logViolation(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($attempt);

        if ($attempt->isSubmitted()) {
            return response()->json(['success' => false, 'message' => 'Ujian telah dikumpulkan.'], 403);
        }

        $quiz = $attempt->quiz;

        // Mode Open Book tidak memantau fullscreen, jadi tidak ada pelanggaran.
        if (! $quiz->require_fullscreen) {
            return response()->json([
                'success' => false,
                'message' => 'Mode Open Book tidak memantau layar penuh.',
            ], 422);
        }

        $validated = $request->validate([
            'violation_type' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $attempt->increment('violation_count');
        $attempt->update([
            'is_in_fullscreen' => false,
            'last_activity_at' => Carbon::now(),
        ]);

        AttemptViolation::create([
            'quiz_attempt_id' => $attempt->id,
            'violation_type' => $validated['violation_type'],
            'description' => $validated['description'] ?? 'Keluar dari mode fullscreen',
            'occurred_at' => Carbon::now(),
        ]);

        // Auto-submit saat jumlah pelanggaran mencapai batas yang diatur guru.
        $autoSubmitted = false;

        if ($quiz->max_violations > 0 && $attempt->violation_count >= $quiz->max_violations) {
            $this->finalizeSubmission($attempt);
            $autoSubmitted = true;
        }

        return response()->json([
            'success' => true,
            'violation_count' => (int) $attempt->violation_count,
            'is_in_fullscreen' => false,
            'submitted' => $autoSubmitted,
            'redirect_url' => $autoSubmitted ? route('siswa.attempts.result', $attempt) : null,
            'message' => $autoSubmitted
                ? 'Batas pelanggaran tercapai. Ujian otomatis dikumpulkan.'
                : 'Pelanggaran keluar fullscreen telah dicatat dan dilaporkan.',
        ]);
    }

    /**
     * Heartbeat / Ping berkala untuk mendeteksi status live siswa
     */
    public function heartbeat(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($attempt);

        if ($attempt->isSubmitted()) {
            return response()->json([
                'success' => false,
                'submitted' => true,
                'redirect_url' => route('siswa.attempts.result', $attempt),
            ]);
        }

        // Finalisasi otomatis jika waktu pengerjaan sudah habis.
        if ($this->finalizeIfExpired($attempt)) {
            return response()->json([
                'success' => false,
                'submitted' => true,
                'redirect_url' => route('siswa.attempts.result', $attempt),
                'message' => 'Waktu ujian telah habis. Jawaban Anda dikumpulkan otomatis.',
            ]);
        }

        $requireFullscreen = (bool) $attempt->quiz->require_fullscreen;

        $inFullscreen = $requireFullscreen
            ? ($request->has('is_in_fullscreen') ? $request->boolean('is_in_fullscreen') : $attempt->is_in_fullscreen)
            : false;

        $attempt->update([
            'is_in_fullscreen' => $inFullscreen,
            'last_activity_at' => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'is_in_fullscreen' => $attempt->is_in_fullscreen,
            'require_fullscreen' => $requireFullscreen,
            'violation_count' => $attempt->violation_count,
            'remaining_seconds' => $attempt->remainingSeconds(),
        ]);
    }

    /**
     * Submit / Kumpulkan jawaban kuis akhir oleh siswa
     */
    public function submit(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeAttempt($attempt);

        if ($attempt->isSubmitted()) {
            return redirect()->route('siswa.attempts.result', $attempt);
        }

        $this->finalizeSubmission($attempt);

        return redirect()->route('siswa.attempts.result', $attempt)
            ->with('success', 'Ujian Anda telah berhasil dikumpulkan!');
    }

    /**
     * Halaman hasil pengerjaan kuis siswa
     */
    public function result(QuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeAttempt($attempt);

        // Attempt yang masih berjalan belum punya hasil. Arahkan siswa kembali
        // ke lembar ujian agar tidak melihat halaman "sudah dikumpulkan".
        if ($attempt->isInProgress()) {
            return redirect()->route('siswa.attempts.take', $attempt);
        }

        $attempt->load([
            'quiz.subject',
            'quiz.teacher',
            'answers.question',
            'answers.selectedOption',
            'answers.essayGrade',
        ]);

        // Deteksi pengumpulan otomatis karena batas pelanggaran tercapai.
        $autoSubmitted = (int) $attempt->quiz->max_violations > 0
            && (int) $attempt->violation_count >= (int) $attempt->quiz->max_violations;

        // Batas nilai efektif per komponen. Kuis yang hanya berisi PG atau hanya
        // esai tetap menghasilkan nilai maksimal 100, sehingga tampilan rincian
        // nilai harus memakai batas efektif ini, bukan bobot mentah kuis.
        $scoreLimits = $this->gradingService->scoreLimitsForQuiz($attempt->quiz);

        return view('siswa.quiz.result', compact('attempt', 'autoSubmitted', 'scoreLimits'));
    }

    /**
     * Proses finalisasi pengumpulan kuis: nilai otomatis PG dan kalkulasi status esai
     */
    private function finalizeSubmission(QuizAttempt $attempt): void
    {
        if ($attempt->isSubmitted()) {
            return;
        }

        $attempt->update([
            'submitted_at' => Carbon::now(),
            'status' => 'submitted',
        ]);

        // 1. Nilai PG secara otomatis (FR-09 & AC-05)
        $this->gradingService->gradeMultipleChoice($attempt);

        // 2. Hitung nilai akhir dan atur status (grading_pending vs completed) (FR-11, AC-07, AC-08)
        $this->gradingService->calculateFinalScore($attempt);
    }

    /**
     * Kumpulkan otomatis attempt yang sudah melewati batas waktu.
     * Mengembalikan true jika attempt sudah tidak bisa menerima jawaban baru.
     */
    private function finalizeIfExpired(QuizAttempt $attempt): bool
    {
        if ($attempt->isSubmitted()) {
            return true;
        }

        if ($attempt->remainingSeconds() > 0) {
            return false;
        }

        $this->finalizeSubmission($attempt);

        return true;
    }

    /**
     * Respons seragam ketika attempt sudah ditutup (submitted/expired).
     */
    private function closedAttemptResponse(
        Request $request,
        QuizAttempt $attempt,
        bool $expired = false
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson()) {
            return response()->json([
                'success' => false,
                'submitted' => true,
                'redirect_url' => route('siswa.attempts.result', $attempt),
                'message' => $expired
                    ? 'Waktu ujian telah habis. Jawaban Anda dikumpulkan otomatis.'
                    : 'Ujian telah dikumpulkan.',
            ], $expired ? 409 : 403);
        }

        return redirect()->route('siswa.attempts.result', $attempt)->with(
            'error',
            $expired
                ? 'Waktu ujian telah habis. Jawaban Anda telah dikumpulkan otomatis oleh sistem.'
                : 'Ujian telah dikumpulkan.'
        );
    }

    /**
     * Respons ketika data jawaban tidak valid untuk attempt yang sedang berjalan.
     */
    private function invalidAnswerResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 422);
        }

        return back()->withErrors(['answer' => $message]);
    }

    /**
     * Otorisasi kepemilikan attempt siswa
     */
    private function authorizeAttempt(QuizAttempt $attempt): void
    {
        if (Auth::id() !== $attempt->student_id && Auth::user()->role !== 'admin') {
            abort(403, 'Akses Ditolak: Anda tidak dapat mengakses lembar ujian siswa lain.');
        }
    }

    /**
     * Validasi kelas siswa dan jadwal akses kuis (FR-06 & AC-03)
     */
    private function authorizeAccess(Quiz $quiz): void
    {
        $student = Auth::user();

        // 1. Cek apakah siswa terdaftar di kelas sasaran kuis
        $quizSemesterId = $quiz->classSubject?->semester_id ?? Semester::current()?->id;
        $isEnrolled = $quizSemesterId
            ? $student->classEnrollments()
                ->where('class_id', $quiz->class_id)
                ->where('semester_id', $quizSemesterId)
                ->exists()
            : $student->classes()->where('classes.id', $quiz->class_id)->exists();
        if (! $isEnrolled) {
            abort(403, 'Akses Ditolak: Kuis ini tidak ditujukan untuk kelas Anda.');
        }

        // 2. Cek status publikasi kuis
        if ($quiz->status !== 'published') {
            abort(403, 'Kuis ini belum dibuka atau telah ditutup oleh guru.');
        }

        // 3. Cek jadwal pengerjaan kuis
        $now = Carbon::now();
        if ($now->lt($quiz->start_time)) {
            abort(403, 'Kuis belum dapat dimulai. Waktu mulai adalah '.$quiz->start_time->format('d/m/Y H:i').'.');
        }

        if ($now->gt($quiz->end_time)) {
            abort(403, 'Waktu pelaksanaan kuis telah berakhir pada '.$quiz->end_time->format('d/m/Y H:i').'.');
        }
    }
}
