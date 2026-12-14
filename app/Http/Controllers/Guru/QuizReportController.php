<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use League\Csv\Writer;

class QuizReportController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Ambil daftar kuis yang dapat diakses guru
        $quizzesQuery = Quiz::with(['subject', 'schoolClass', 'classSubject.semester.academicYear'])
            ->latest();

        if ($user->role !== 'admin') {
            $quizzesQuery->where('teacher_id', $user->id);
        }

        $allQuizzes = $quizzesQuery->get();

        if ($allQuizzes->isEmpty()) {
            return view('guru.quizzes.recap-empty');
        }

        // Tentukan kuis terpilih berdasarkan query string, lalu prioritaskan
        // kuis pada periode berjalan agar data yang tampil langsung relevan.
        $selectedQuizId = $request->query('quiz_id');
        $currentSemesterId = Semester::current()?->id;
        $quiz = $allQuizzes->firstWhere('id', $selectedQuizId)
            ?? ($currentSemesterId
                ? $allQuizzes->first(fn (Quiz $candidate) => (int) ($candidate->classSubject?->semester_id ?? 0) === (int) $currentSemesterId)
                : null)
            ?? $allQuizzes->first();

        return $this->renderRecapView(
            $quiz,
            $allQuizzes,
            false,
            $this->shouldIncludeUnattempted($request->query('unattempted'))
        );
    }

    public function recap(Request $request, Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $user = Auth::user();
        $quizzesQuery = Quiz::with(['subject', 'schoolClass', 'classSubject.semester.academicYear'])->latest();
        if ($user->role !== 'admin') {
            $quizzesQuery->where('teacher_id', $user->id);
        }
        $allQuizzes = $quizzesQuery->get();

        return $this->renderRecapView(
            $quiz,
            $allQuizzes,
            false,
            $this->shouldIncludeUnattempted($request->query('unattempted'))
        );
    }

    public function print(Request $request, Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $user = Auth::user();
        $quizzesQuery = Quiz::with(['subject', 'schoolClass', 'classSubject.semester.academicYear'])->latest();
        if ($user->role !== 'admin') {
            $quizzesQuery->where('teacher_id', $user->id);
        }
        $allQuizzes = $quizzesQuery->get();

        return $this->renderRecapView(
            $quiz,
            $allQuizzes,
            true,
            $this->shouldIncludeUnattempted($request->query('unattempted'))
        );
    }

    /**
     * Unduh rekap nilai kuis sebagai CSV.
     */
    public function export(Request $request, Quiz $quiz): Response
    {
        $this->authorizeQuiz($quiz);

        $quiz->load(['subject', 'teacher', 'schoolClass', 'classSubject.semester.academicYear']);
        $kkm = $quiz->teacher?->kkmValue() ?? 75;
        $semesterId = $quiz->classSubject?->semester_id ?? Semester::current()?->id;
        $includeUnattempted = $this->shouldIncludeUnattempted($request->query('unattempted'));

        $students = $semesterId
            ? $quiz->schoolClass->enrollments()
                ->where('semester_id', $semesterId)
                ->with('student')
                ->get()
                ->pluck('student')
                ->sortBy('name')
                ->values()
            : $quiz->schoolClass->students()->orderBy('name')->get();

        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->orderByDesc('attempt_number')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->unique('student_id')
            ->keyBy('student_id');

        $csv = Writer::createFromString('');
        $csv->insertOne(['No', 'NIS', 'Nama siswa', 'Kelas', 'Status', 'Nilai PG', 'Nilai esai', 'Nilai akhir', 'Keterangan']);

        $row = 0;
        foreach ($students as $student) {
            $attempt = $attempts->get($student->id);
            $isCompleted = $attempt && $attempt->status === 'completed' && $attempt->final_score !== null;

            if (! $isCompleted && ! $includeUnattempted) {
                continue;
            }

            $row++;
            $csv->insertOne([
                $row,
                $student->nis ?? '—',
                $student->name,
                $quiz->schoolClass->name,
                $isCompleted ? 'Selesai' : ($attempt ? 'Belum selesai' : 'Belum mengerjakan'),
                $attempt?->mc_score !== null ? number_format((float) $attempt->mc_score, 1, ',', '.') : '',
                $attempt?->essay_score !== null ? number_format((float) $attempt->essay_score, 1, ',', '.') : '',
                $isCompleted ? number_format((float) $attempt->final_score, 1, ',', '.') : '',
                $isCompleted ? ((float) $attempt->final_score >= $kkm ? 'Tuntas' : 'Belum tuntas') : '',
            ]);
        }

        $filename = 'nilai-'.Str::slug($quiz->title).'-'.now()->format('Ymd-His').'.csv';

        return response("\xEF\xBB\xBF".(string) $csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Analisis butir soal: tingkat kesukaran, daya pembeda, dan distribusi pilihan.
     */
    public function itemAnalysis(Request $request, Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $quiz->load(['subject', 'teacher', 'schoolClass', 'classSubject.semester.academicYear', 'questions.options']);
        $kkm = $quiz->teacher?->kkmValue() ?? 75;
        $semesterId = $quiz->classSubject?->semester_id ?? Semester::current()?->id;

        $students = $semesterId
            ? $quiz->schoolClass->enrollments()
                ->where('semester_id', $semesterId)
                ->with('student')
                ->get()
                ->pluck('student')
                ->sortBy('name')
                ->values()
            : $quiz->schoolClass->students()->orderBy('name')->get();

        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->where('status', 'completed')
            ->orderByDesc('attempt_number')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->unique('student_id')
            ->values();

        $answers = StudentAnswer::query()
            ->whereIn('quiz_attempt_id', $attempts->pluck('id'))
            ->get()
            ->groupBy('question_id');

        // Kelompok atas/bawah 27% dipakai untuk menghitung daya pembeda.
        $ranked = $attempts->sortByDesc(fn (QuizAttempt $attempt) => (float) ($attempt->final_score ?? 0))->values();
        $groupSize = $ranked->isEmpty() ? 0 : max(1, (int) ceil($ranked->count() * 0.27));
        $upperIds = $ranked->take($groupSize)->pluck('id')->all();
        $lowerIds = $ranked->reverse()->take($groupSize)->pluck('id')->all();

        $items = $quiz->questions->values()->map(function (Question $question, int $index) use ($answers, $upperIds, $lowerIds) {
            $questionAnswers = $answers->get($question->id, collect());
            $responseCount = $questionAnswers->count();

            if ($question->type === 'multiple_choice') {
                $correctCount = $questionAnswers->filter(fn (StudentAnswer $answer) => (bool) $answer->is_correct)->count();
                $difficulty = $responseCount > 0 ? round($correctCount / $responseCount, 2) : null;

                $upperCorrect = $questionAnswers
                    ->whereIn('quiz_attempt_id', $upperIds)
                    ->filter(fn (StudentAnswer $answer) => (bool) $answer->is_correct)
                    ->count();
                $lowerCorrect = $questionAnswers
                    ->whereIn('quiz_attempt_id', $lowerIds)
                    ->filter(fn (StudentAnswer $answer) => (bool) $answer->is_correct)
                    ->count();

                $upperTotal = count($upperIds);
                $lowerTotal = count($lowerIds);
                $discrimination = ($upperTotal > 0 && $lowerTotal > 0)
                    ? round($upperCorrect / $upperTotal - $lowerCorrect / $lowerTotal, 2)
                    : null;

                $options = $question->options->map(fn ($option) => [
                    'label' => $option->option_label,
                    'text' => $option->option_text,
                    'is_correct' => (bool) $option->is_correct,
                    'count' => $questionAnswers->where('selected_option_id', $option->id)->count(),
                    'share' => $responseCount > 0
                        ? round($questionAnswers->where('selected_option_id', $option->id)->count() / $responseCount * 100, 1)
                        : 0.0,
                ]);

                return [
                    'number' => $index + 1,
                    'type' => 'Pilihan ganda',
                    'text' => $question->question_text,
                    'responses' => $responseCount,
                    'correct_count' => $correctCount,
                    'difficulty' => $difficulty,
                    'difficulty_label' => $this->difficultyLabel($difficulty),
                    'discrimination' => $discrimination,
                    'discrimination_label' => $this->discriminationLabel($discrimination),
                    'options' => $options,
                    'average_score' => null,
                    'max_score' => (float) $question->score_weight,
                ];
            }

            $scored = $questionAnswers->filter(fn (StudentAnswer $answer) => $answer->score_earned !== null);
            $averageScore = $scored->isNotEmpty()
                ? round($scored->avg(fn (StudentAnswer $answer) => (float) $answer->score_earned), 2)
                : null;

            return [
                'number' => $index + 1,
                'type' => 'Esai',
                'text' => $question->question_text,
                'responses' => $responseCount,
                'correct_count' => null,
                'difficulty' => null,
                'difficulty_label' => null,
                'discrimination' => null,
                'discrimination_label' => null,
                'options' => collect(),
                'average_score' => $averageScore,
                'max_score' => (float) $question->score_weight,
            ];
        });

        return view('guru.quizzes.analysis', [
            'quiz' => $quiz,
            'kkm' => $kkm,
            'items' => $items,
            'attemptCount' => $attempts->count(),
        ]);
    }

    private function difficultyLabel(?float $difficulty): ?string
    {
        if ($difficulty === null) {
            return null;
        }

        return match (true) {
            $difficulty < 0.30 => 'Sukar',
            $difficulty <= 0.70 => 'Sedang',
            default => 'Mudah',
        };
    }

    private function discriminationLabel(?float $discrimination): ?string
    {
        if ($discrimination === null) {
            return null;
        }

        return match (true) {
            $discrimination < 0.20 => 'Jelek',
            $discrimination < 0.30 => 'Rendah',
            $discrimination < 0.40 => 'Cukup',
            default => 'Baik',
        };
    }

    private function renderRecapView(
        Quiz $quiz,
        $allQuizzes,
        bool $printOnly = false,
        bool $includeUnattempted = true
    ): View {
        $quiz->load(['subject', 'teacher', 'schoolClass', 'classSubject.semester.academicYear']);
        $kkm = $quiz->teacher?->kkmValue() ?? 75;
        $semesterId = $quiz->classSubject?->semester_id ?? Semester::current()?->id;
        $periodLabel = $quiz->classSubject?->semester
            ? $quiz->classSubject->semester->academicYear->name.' • '.$quiz->classSubject->semester->name
            : ($quiz->schoolClass->academic_year ?? 'Periode lama');
        $defaultPeriodKey = $quiz->classSubject?->semester
            ? 'semester-'.$quiz->classSubject->semester_id
            : 'legacy-'.($quiz->schoolClass->academic_year ?? 'Periode lama');
        $quizOptions = $allQuizzes->map(function (Quiz $quizOption) {
            $semester = $quizOption->classSubject?->semester;
            $academicYear = $semester?->academicYear?->name
                ?? $quizOption->schoolClass->academic_year
                ?? 'Periode lama';

            return [
                'id' => $quizOption->id,
                'title' => $quizOption->title,
                'class_id' => $quizOption->class_id,
                'class_name' => $quizOption->schoolClass->name,
                'subject_id' => $quizOption->subject_id,
                'subject_name' => $quizOption->subject->name,
                'academic_year' => $academicYear,
                'period_key' => $semester ? 'semester-'.$semester->id : 'legacy-'.$academicYear,
                'semester_label' => $semester
                    ? $academicYear.' • '.$semester->name
                    : $academicYear,
                'scheduled_at' => $quizOption->start_time?->getTimestamp() ?? 0,
                'scheduled_label' => $quizOption->start_time?->format('d/m/Y H:i') ?? 'Jadwal belum tersedia',
            ];
        })->values();
        $classOptions = $quizOptions->unique('class_id')
            ->map(fn (array $option) => ['id' => $option['class_id'], 'name' => $option['class_name']])
            ->sortBy('name')
            ->values();
        $periodOptions = $quizOptions->unique('period_key')
            ->map(fn (array $option) => ['key' => $option['period_key'], 'label' => $option['semester_label']])
            ->sortBy('label')
            ->values();
        $subjectOptions = $quizOptions->unique('subject_id')
            ->map(fn (array $option) => ['id' => $option['subject_id'], 'name' => $option['subject_name']])
            ->sortBy('name')
            ->values();
        if (Auth::user()->role !== 'admin') {
            $assignedSubjectOptions = Auth::user()->classSubjects()
                ->with('subject')
                ->get()
                ->map(fn ($classSubject) => [
                    'id' => $classSubject->subject->id,
                    'name' => $classSubject->subject->name,
                ]);

            $subjectOptions = $subjectOptions
                ->merge($assignedSubjectOptions)
                ->unique('id')
                ->sortBy('name')
                ->values();
        }

        // Ambil semua siswa di kelas sasaran kuis
        $students = $semesterId
            ? $quiz->schoolClass->enrollments()
                ->where('semester_id', $semesterId)
                ->with('student')
                ->get()
                ->pluck('student')
                ->sortBy('name')
                ->values()
            : $quiz->schoolClass->students()->orderBy('name')->get();

        // Batasi attempt pada daftar siswa kelas agar semua ringkasan memakai kohor yang sama.
        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->with('remedialCode')
            ->orderBy('student_id')
            ->orderByDesc('attempt_number')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->unique('student_id')
            ->keyBy('student_id');

        $completedAttempts = $attempts->where('status', 'completed')
            ->filter(fn ($attempt) => $attempt->final_score !== null);
        $completedCount = $completedAttempts->count();
        $completedByStudent = $completedAttempts->keyBy('student_id');

        $classStudentCount = $students->count();
        $scoredStudentIds = $completedAttempts->pluck('student_id')->all();
        $unscoredCount = max(0, $classStudentCount - $completedCount);

        // Mode include memakai seluruh siswa kelas (tanpa nilai = 0).
        // Mode exclude hanya memakai siswa yang sudah punya nilai selesai.
        $statStudents = $includeUnattempted
            ? $students
            : $students->filter(fn ($student) => in_array($student->id, $scoredStudentIds, true))->values();
        $statStudentCount = $statStudents->count();

        // Tabel rincian mengikuti mode switch: saat hanya siswa yang sudah
        // ujian dihitung, siswa tanpa nilai selesai tidak ditampilkan juga.
        $tableStudents = $includeUnattempted ? $students : $statStudents;

        $classScores = $statStudents->map(
            fn ($student) => (float) ($completedByStudent->get($student->id)?->final_score ?? 0)
        );
        $averageFinal = $classScores->avg();
        $maxFinal = $classScores->max();
        $minFinal = $classScores->min();
        $scoreDistribution = [
            '0–59' => 0,
            '60–74' => 0,
            '75–84' => 0,
            '85–100' => 0,
        ];

        foreach ($classScores as $score) {
            $range = match (true) {
                $score < 60 => '0–59',
                $score < 75 => '60–74',
                $score < 85 => '75–84',
                default => '85–100',
            };
            $scoreDistribution[$range]++;
        }

        $passedCount = $classScores->filter(fn ($score) => $score >= $kkm)->count();
        $needsFollowUpCount = $completedAttempts
            ->filter(fn ($attempt) => (float) $attempt->final_score < $kkm)
            ->count();
        $passRate = $statStudentCount > 0
            ? ($passedCount / $statStudentCount) * 100
            : null;
        $averageMcScore = $statStudents->avg(
            fn ($student) => (float) ($attempts->get($student->id)?->mc_score ?? 0)
        );
        $averageEssayScore = $statStudents->avg(
            fn ($student) => (float) ($attempts->get($student->id)?->essay_score ?? 0)
        );

        $averageForClass = function (Quiz $targetQuiz) use ($students, $includeUnattempted): ?float {
            if ($students->isEmpty()) {
                return null;
            }

            $cohort = $students;

            if (! $includeUnattempted) {
                $scoredIds = QuizAttempt::where('quiz_id', $targetQuiz->id)
                    ->whereIn('student_id', $students->pluck('id'))
                    ->orderBy('student_id')
                    ->orderByDesc('attempt_number')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->get(['student_id', 'status', 'final_score'])
                    ->unique('student_id')
                    ->filter(fn ($attempt) => $attempt->status === 'completed' && $attempt->final_score !== null)
                    ->pluck('student_id')
                    ->all();

                $cohort = $students->filter(
                    fn ($student) => in_array($student->id, $scoredIds, true)
                )->values();

                if ($cohort->isEmpty()) {
                    return null;
                }
            }

            $scoresByStudent = QuizAttempt::where('quiz_id', $targetQuiz->id)
                ->whereIn('student_id', $cohort->pluck('id'))
                ->orderBy('student_id')
                ->orderByDesc('attempt_number')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get(['student_id', 'status', 'final_score'])
                ->unique('student_id')
                ->filter(fn ($attempt) => $attempt->status === 'completed' && $attempt->final_score !== null)
                ->pluck('final_score', 'student_id');

            return round($cohort->avg(
                fn ($student) => (float) ($scoresByStudent->get($student->id) ?? 0)
            ), 1);
        };

        // Trend rata-rata dari 5 kuis terakhir di kelas yang sama
        $recentQuizzes = $allQuizzes
            ->filter(fn (Quiz $candidate) => $candidate->class_id === $quiz->class_id
                && $candidate->subject_id === $quiz->subject_id
                && ($candidate->classSubject?->semester_id ?? null) === ($quiz->classSubject?->semester_id ?? null))
            ->values()
            ->take(5)
            ->reverse();

        $trendData = [];
        foreach ($recentQuizzes as $rq) {
            $trendData[] = [
                'id' => $rq->id,
                'title' => $rq->title,
                'avg' => $averageForClass($rq),
                'is_current' => $rq->id === $quiz->id,
            ];
        }

        // Hitung selisih dengan kuis sebelumnya jika ada
        $prevQuiz = $recentQuizzes->where('id', '!=', $quiz->id)->last();
        $diffFromPrev = null;
        if ($prevQuiz && $averageFinal !== null) {
            $prevAvg = $averageForClass($prevQuiz);
            if ($prevAvg !== null) {
                $diffFromPrev = round($averageFinal - $prevAvg, 1);
            }
        }

        $data = compact(
            'quiz',
            'periodLabel',
            'defaultPeriodKey',
            'allQuizzes',
            'quizOptions',
            'classOptions',
            'periodOptions',
            'subjectOptions',
            'students',
            'statStudents',
            'tableStudents',
            'attempts',
            'kkm',
            'completedCount',
            'classStudentCount',
            'statStudentCount',
            'unscoredCount',
            'includeUnattempted',
            'averageFinal',
            'maxFinal',
            'minFinal',
            'scoreDistribution',
            'passedCount',
            'needsFollowUpCount',
            'passRate',
            'averageMcScore',
            'averageEssayScore',
            'trendData',
            'diffFromPrev'
        );

        return view($printOnly ? 'guru.quizzes.recap-print' : 'guru.quizzes.recap', $data);
    }

    private function shouldIncludeUnattempted(mixed $mode): bool
    {
        // Default lama tetap dipakai: siswa tanpa nilai ikut dihitung 0.
        return $mode !== 'exclude';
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
