<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\QuizAttempt;
use App\Models\RemedialCode;
use App\Models\Semester;
use App\Services\FisherYatesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RemedialController extends Controller
{
    public function __construct(
        protected FisherYatesService $fisherYatesService
    ) {}

    /**
     * Halaman input kode ujian susulan/remedial siswa.
     */
    public function index(): View
    {
        $student = Auth::user();

        $attempts = QuizAttempt::where('student_id', $student->id)
            ->whereNotNull('remedial_code_id')
            ->with(['quiz.subject', 'quiz.teacher', 'quiz.schoolClass', 'remedialCode'])
            ->latest('started_at')
            ->latest('id')
            ->get();

        return view('siswa.remedial.index', compact('attempts'));
    }

    /**
     * Tukar kode 6 digit dengan attempt ujian susulan baru.
     */
    public function redeem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ], [
            'code.required' => 'Masukkan kode ujian susulan 6 digit.',
            'code.digits' => 'Kode ujian susulan harus terdiri dari 6 angka.',
        ]);

        $student = Auth::user();

        $remedialCode = RemedialCode::query()
            ->usable()
            ->where('code', $validated['code'])
            ->with('quiz')
            ->latest('id')
            ->first();

        if (! $remedialCode || ! $remedialCode->quiz) {
            return back()->withInput()->withErrors([
                'code' => 'Kode ujian susulan tidak ditemukan atau sudah kedaluwarsa. Minta kode baru kepada guru.',
            ]);
        }

        $quiz = $remedialCode->quiz;

        if ($quiz->status !== 'closed') {
            return back()->withInput()->withErrors([
                'code' => 'Kode ini hanya berlaku untuk kuis yang sudah ditutup oleh guru.',
            ]);
        }

        $quizSemesterId = $quiz->classSubject?->semester_id ?? Semester::current()?->id;
        $isEnrolled = $quizSemesterId
            ? $student->classEnrollments()
                ->where('class_id', $quiz->class_id)
                ->where('semester_id', $quizSemesterId)
                ->exists()
            : $student->classes()->where('classes.id', $quiz->class_id)->exists();

        if (! $isEnrolled) {
            return back()->withInput()->withErrors([
                'code' => 'Kode ini bukan untuk kelas Anda.',
            ]);
        }

        if (! $quiz->questions()->exists()) {
            return back()->withInput()->withErrors([
                'code' => 'Kuis ini belum memiliki soal. Hubungi guru pengampu.',
            ]);
        }

        $alreadyUsed = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->where('remedial_code_id', $remedialCode->id)
            ->exists();

        if ($alreadyUsed) {
            return back()->withInput()->withErrors([
                'code' => 'Anda sudah memakai kode ini. Setiap kode hanya dapat dipakai satu kali per siswa.',
            ]);
        }

        $latestAttempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if ($latestAttempt?->isInProgress()) {
            return redirect()->route('siswa.attempts.take', $latestAttempt)
                ->with('error', 'Masih ada pengerjaan yang berlangsung. Selesaikan dahulu sebelum memakai kode ujian susulan.');
        }

        $attempt = DB::transaction(function () use ($quiz, $student, $remedialCode) {
            $attemptNumber = (int) QuizAttempt::where('quiz_id', $quiz->id)
                ->where('student_id', $student->id)
                ->max('attempt_number') + 1;

            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'remedial_code_id' => $remedialCode->id,
                'student_id' => $student->id,
                'attempt_number' => $attemptNumber,
                'started_at' => now(),
                'status' => 'in_progress',
                'is_in_fullscreen' => (bool) $quiz->require_fullscreen,
                'violation_count' => 0,
                'last_activity_at' => now(),
            ]);

            $this->fisherYatesService->initializeAttemptQuestions($attempt);

            return $attempt;
        });

        return redirect()->route('siswa.attempts.take', $attempt)
            ->with('success', "Kode berhasil digunakan. Ujian susulan \"{$quiz->title}\" dimulai.");
    }
}
