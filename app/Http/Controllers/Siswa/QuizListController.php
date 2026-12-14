<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QuizListController extends Controller
{
    /**
     * Halaman Kuis Saya: daftar kuis tersedia, dikerjakan, mendatang, dan selesai.
     */
    public function myQuizzes(Request $request): View
    {
        $student = Auth::user();
        $validated = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);

        // Filter periode memakai semester aktif sebagai default. Pengguna tetap
        // bisa memilih "Semua periode" lewat semester_id kosong yang dikirim form.
        $hasExplicitPeriodFilter = $request->exists('semester_id') || $request->exists('academic_year_id');
        $currentSemester = Semester::current();
        $historyAcademicYearId = isset($validated['academic_year_id'])
            ? (int) $validated['academic_year_id']
            : null;
        $historySemesterId = isset($validated['semester_id'])
            ? (int) $validated['semester_id']
            : null;
        $historySemester = $historySemesterId
            ? Semester::find($historySemesterId)
            : null;
        if ($historySemester && $historyAcademicYearId === null) {
            $historyAcademicYearId = (int) $historySemester->academic_year_id;
        } elseif ($historySemester && (int) $historySemester->academic_year_id !== $historyAcademicYearId) {
            $historySemesterId = null;
        }

        if (! $hasExplicitPeriodFilter && $currentSemester) {
            $historySemesterId = (int) $currentSemester->id;
            $historyAcademicYearId = (int) $currentSemester->academic_year_id;
        }

        $wantsAllPeriods = $hasExplicitPeriodFilter
            && $historyAcademicYearId === null
            && $historySemesterId === null;
        $hasPeriodConstraint = ! $wantsAllPeriods
            && ($historyAcademicYearId !== null || $historySemesterId !== null);

        $semester = $currentSemester;
        $classIds = $semester && ! $hasPeriodConstraint && ! $wantsAllPeriods
            ? $student->classEnrollments()->where('semester_id', $semester->id)->pluck('class_id')
            : $student->classes()->pluck('classes.id');

        if ($hasPeriodConstraint) {
            $enrollmentQuery = $student->classEnrollments();
            if ($historySemesterId) {
                $enrollmentQuery->where('semester_id', $historySemesterId);
            } elseif ($historyAcademicYearId) {
                $enrollmentQuery->whereHas('semester', fn ($semesterQuery) => $semesterQuery->where('academic_year_id', $historyAcademicYearId));
            }
            $classIds = $classIds->merge($enrollmentQuery->pluck('class_id'))->unique()->values();
        }

        $now = Carbon::now();

        $search = trim((string) $request->query('search', ''));
        $subjectId = $request->query('subject');
        $sort = $request->query('sort', 'deadline');

        $quizzesQuery = Quiz::whereIn('class_id', $classIds)
            ->when($semester && ! $hasPeriodConstraint && ! $wantsAllPeriods, fn ($query) => $query->where(function ($periodQuery) use ($semester) {
                $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $semester->id))
                    ->orWhere(function ($legacyQuery) use ($semester) {
                        $legacyQuery->whereNull('class_subject_id')
                            ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id));
                    });
            }))
            ->when($hasPeriodConstraint, fn ($query) => $query->where(function ($periodQuery) use ($historyAcademicYearId, $historySemesterId) {
                if ($historySemesterId !== null) {
                    $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $historySemesterId));
                    if ($historyAcademicYearId !== null) {
                        $periodQuery->orWhere(function ($legacyQuery) use ($historyAcademicYearId) {
                            $legacyQuery->whereNull('class_subject_id')
                                ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $historyAcademicYearId));
                        });
                    }
                } else {
                    $periodQuery->whereHas('classSubject.semester', fn ($semesterQuery) => $semesterQuery->where('academic_year_id', $historyAcademicYearId))
                        ->orWhere(function ($legacyQuery) use ($historyAcademicYearId) {
                            $legacyQuery->whereNull('class_subject_id')
                                ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $historyAcademicYearId));
                        });
                }
            }))
            ->whereIn('status', ['published', 'closed'])
            ->with(['subject', 'teacher', 'schoolClass'])
            ->withCount('questions');

        if ($search !== '') {
            $quizzesQuery->where('title', 'like', '%'.$search.'%');
        }

        if ($subjectId) {
            $quizzesQuery->where('subject_id', $subjectId);
        }

        $allQuizzes = $quizzesQuery->get();

        $myAttempts = QuizAttempt::where('student_id', $student->id)
            ->whereIn('quiz_id', $allQuizzes->pluck('id'))
            ->with('quiz')
            ->orderBy('id')
            ->get()
            ->keyBy('quiz_id');

        $inProgressQuizzes = $allQuizzes->filter(function (Quiz $quiz) use ($myAttempts) {
            $attempt = $myAttempts->get($quiz->id);

            return $attempt && $attempt->isInProgress();
        });

        $availableQuizzes = $allQuizzes->filter(function (Quiz $quiz) use ($now, $myAttempts) {
            $attempt = $myAttempts->get($quiz->id);

            return $now->betweenIncluded($quiz->start_time, $quiz->end_time) && ! $attempt;
        });

        $upcomingQuizzes = $allQuizzes->filter(function (Quiz $quiz) use ($myAttempts) {
            $attempt = $myAttempts->get($quiz->id);

            return $quiz->start_time->isFuture() && (! $attempt || ! $attempt->isSubmitted());
        });

        $completedQuizzes = $allQuizzes->filter(function (Quiz $quiz) use ($myAttempts) {
            $attempt = $myAttempts->get($quiz->id);

            return ($attempt && $attempt->isSubmitted())
                || ($quiz->end_time->isPast() && ! $attempt);
        });

        $sortQuizzes = function (Collection $quizzes) use ($sort) {
            return match ($sort) {
                'newest' => $quizzes->sortByDesc('start_time')->values(),
                'title' => $quizzes->sortBy(fn (Quiz $quiz) => mb_strtolower($quiz->title))->values(),
                default => $quizzes->sortBy('end_time')->values(),
            };
        };

        $availableQuizzes = $sortQuizzes($availableQuizzes);
        $inProgressQuizzes = $sortQuizzes($inProgressQuizzes);
        $upcomingQuizzes = $sortQuizzes($upcomingQuizzes);
        $completedQuizzes = $sortQuizzes($completedQuizzes);

        $historyQuery = QuizAttempt::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['in_progress', 'submitted', 'grading_pending', 'completed'])
            ->when($hasPeriodConstraint, fn ($query) => $query->whereHas('quiz', function ($quizQuery) use ($historyAcademicYearId, $historySemesterId) {
                $quizQuery->where(function ($periodQuery) use ($historyAcademicYearId, $historySemesterId) {
                    if ($historySemesterId !== null) {
                        $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $historySemesterId));
                        if ($historyAcademicYearId !== null) {
                            $periodQuery->orWhere(function ($legacyQuery) use ($historyAcademicYearId) {
                                $legacyQuery->whereNull('class_subject_id')
                                    ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $historyAcademicYearId));
                            });
                        }
                    } else {
                        $periodQuery->whereHas('classSubject.semester', fn ($semesterQuery) => $semesterQuery->where('academic_year_id', $historyAcademicYearId))
                            ->orWhere(function ($legacyQuery) use ($historyAcademicYearId) {
                                $legacyQuery->whereNull('class_subject_id')
                                    ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $historyAcademicYearId));
                            });
                    }
                });
            }))
            ->with(['quiz.subject', 'quiz.teacher', 'quiz.schoolClass', 'quiz.classSubject.semester.academicYear'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');
        $historyCount = (clone $historyQuery)->count();
        $historyAttempts = $historyQuery->paginate(10)->withQueryString();

        $counts = [
            'available' => $availableQuizzes->count(),
            'in_progress' => $inProgressQuizzes->count(),
            'upcoming' => $upcomingQuizzes->count(),
            'completed' => $completedQuizzes->count(),
            'history' => $historyCount,
        ];

        $activeTab = $request->query('tab', 'available');
        if (! array_key_exists($activeTab, $counts)) {
            $activeTab = 'available';
        }

        $tabQuizzes = match ($activeTab) {
            'in_progress' => $inProgressQuizzes,
            'upcoming' => $upcomingQuizzes,
            'completed' => $completedQuizzes,
            default => $availableQuizzes,
        };

        $quizzes = $this->paginateCollection($tabQuizzes, 9, $request);

        $subjects = $allQuizzes->pluck('subject')->filter()->unique('id')->sortBy('name')->values();
        $semesterOptions = Semester::query()
            ->with('academicYear:id,name')
            ->orderByDesc('academic_year_id')
            ->orderBy('id')
            ->get();

        return view('siswa.quiz.my-quizzes', compact(
            'quizzes',
            'historyAttempts',
            'semesterOptions',
            'myAttempts',
            'activeTab',
            'counts',
            'subjects',
            'search',
            'subjectId',
            'sort',
            'historyAcademicYearId',
            'historySemesterId',
            'wantsAllPeriods'
        ));
    }

    /**
     * Halaman Hasil & Nilai Siswa (transkrip akademik kuis).
     */
    public function results(Request $request): View
    {
        $student = Auth::user();
        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'subject' => ['nullable', 'integer', 'exists:subjects,id'],
            'quiz_id' => ['nullable', 'integer', 'exists:quizzes,id'],
            'status' => ['nullable', 'in:all,pending,completed,graded'],
        ]);
        $statusFilter = $validated['status'] ?? null;
        $academicYearOptions = AcademicYear::query()->orderByDesc('id')->get();
        $semesterOptions = Semester::query()
            ->with('academicYear:id,name')
            ->orderByDesc('academic_year_id')
            ->orderBy('id')
            ->get()
            ->map(fn (Semester $semester) => [
                'id' => $semester->id,
                'academic_year_id' => $semester->academic_year_id,
                'name' => $semester->name,
                'label' => $semester->academicYear->name.' • '.$semester->name,
            ])
            ->values();
        $hasExplicitPeriodFilter = $request->exists('semester_id') || $request->exists('academic_year_id');
        if (! $hasExplicitPeriodFilter) {
            $currentSemester = Semester::current();
            $selectedSemester = $currentSemester;
            $selectedAcademicYearId = (int) ($currentSemester?->academic_year_id ?? AcademicYear::current()?->id ?? 0);
        } else {
            $selectedSemester = isset($validated['semester_id'])
                ? Semester::find($validated['semester_id'])
                : null;
            $legacyYearId = $selectedSemester?->academic_year_id;
            $selectedAcademicYearId = $request->exists('academic_year_id')
                ? (int) ($validated['academic_year_id'] ?? 0)
                : (int) ($legacyYearId ?? AcademicYear::current()?->id ?? 0);
        }
        $selectedAcademicYear = $selectedAcademicYearId > 0
            ? $academicYearOptions->firstWhere('id', $selectedAcademicYearId)
            : null;
        if ($selectedSemester && $selectedAcademicYear
            && (int) $selectedSemester->academic_year_id !== (int) $selectedAcademicYear->id) {
            $selectedSemester = null;
        }
        $selectedSemesterId = $selectedSemester?->id;
        $applyAcademicYear = function ($query) use ($selectedAcademicYear) {
            if ($selectedAcademicYear) {
                $query->whereHas('quiz', fn ($quizQuery) => $quizQuery->where(function ($periodQuery) use ($selectedAcademicYear) {
                    $periodQuery->whereHas('classSubject.semester', fn ($semesterQuery) => $semesterQuery->where('academic_year_id', $selectedAcademicYear->id))
                        ->orWhere(function ($legacyQuery) use ($selectedAcademicYear) {
                            $legacyQuery->whereNull('class_subject_id')
                                ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $selectedAcademicYear->id));
                        });
                }));
            }

            return $query;
        };
        $applySemester = function ($query) use ($selectedSemester) {
            if ($selectedSemester) {
                $query->whereHas('quiz', fn ($quizQuery) => $quizQuery->where(function ($periodQuery) use ($selectedSemester) {
                    $periodQuery->whereHas('classSubject', fn ($classSubjectQuery) => $classSubjectQuery->where('semester_id', $selectedSemester->id))
                        ->orWhere(function ($legacyQuery) use ($selectedSemester) {
                            $legacyQuery->whereNull('class_subject_id')
                                ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $selectedSemester->academic_year_id));
                        });
                }));
            }

            return $query;
        };

        $studentQuizAttempts = $student->quizAttempts()
            ->whereHas('quiz')
            ->with(['quiz.subject', 'quiz.schoolClass', 'quiz.classSubject.semester.academicYear'])
            ->orderByDesc('id')
            ->get()
            ->unique('quiz_id')
            ->values();
        $subjectOptions = $studentQuizAttempts
            ->pluck('quiz.subject')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        $subjectId = $validated['subject_id'] ?? $validated['subject'] ?? null;
        if ($subjectId && ! $subjectOptions->contains(fn (Subject $subject) => (int) $subject->id === (int) $subjectId)) {
            $subjectId = null;
        }

        $optionAttempts = $studentQuizAttempts
            ->when($statusFilter === 'pending', fn ($attempts) => $attempts->filter(
                fn (QuizAttempt $attempt) => in_array($attempt->status, ['submitted', 'grading_pending'], true)
            ))
            ->when(in_array($statusFilter, ['completed', 'graded'], true), fn ($attempts) => $attempts->filter(
                fn (QuizAttempt $attempt) => $attempt->status === 'completed'
            ))
            ->values();

        $quizOptions = $optionAttempts->map(function (QuizAttempt $attempt) {
            $quiz = $attempt->quiz;
            $academicYear = $quiz?->classSubject?->semester?->academicYear;

            return [
                'id' => $quiz?->id,
                'title' => $quiz?->title ?? 'Ujian',
                'subject_id' => $quiz?->subject_id,
                'subject_name' => $quiz?->subject?->name ?? 'Mata pelajaran',
                'class_name' => $quiz?->schoolClass?->name ?? 'Kelas',
                'academic_year_id' => $academicYear?->id ?? $quiz?->schoolClass?->academic_year_id,
                'academic_year_name' => $academicYear?->name ?? $quiz?->schoolClass?->academic_year ?? 'Periode lama',
                'semester_id' => $quiz?->classSubject?->semester?->id,
                'semester_name' => $quiz?->classSubject?->semester?->name,
                'period_label' => $academicYear
                    ? $academicYear->name.' • '.$quiz->classSubject->semester->name
                    : ($quiz?->schoolClass?->academic_year ?? 'Periode lama'),
                'scheduled_at' => $quiz?->start_time?->getTimestamp() ?? 0,
                'submitted_at' => $attempt->submitted_at?->translatedFormat('d M Y H:i') ?? 'Belum dikumpulkan',
                'status' => match ($attempt->status) {
                    'completed' => 'Selesai dinilai',
                    'grading_pending' => 'Menunggu penilaian',
                    'submitted' => 'Sudah dikumpulkan',
                    default => 'Belum selesai',
                },
                // Jangan pernah menaruh nilai kuis tersembunyi di payload
                // pemilih ujian; nilai hanya boleh muncul setelah diumumkan.
                'score' => $attempt->final_score !== null && $quiz?->show_result
                    ? number_format((float) $attempt->final_score, 1, ',', '.')
                    : null,
            ];
        })->values();

        $selectedQuizId = $validated['quiz_id'] ?? null;
        $matchingQuizOptions = $quizOptions->filter(fn (array $option) => (
            ! $selectedAcademicYear
            || (int) $option['academic_year_id'] === (int) $selectedAcademicYear->id
        ) && (
            ! $selectedSemester
            || (int) ($option['semester_id'] ?? 0) === (int) $selectedSemester->id
            || (
                $option['semester_id'] === null
                && (int) ($option['academic_year_id'] ?? 0) === (int) $selectedSemester->academic_year_id
            )
        ) && (
            ! $subjectId
            || (int) $option['subject_id'] === (int) $subjectId
        ));
        if ($selectedQuizId && ! $matchingQuizOptions->contains(fn (array $option) => (int) $option['id'] === (int) $selectedQuizId)) {
            $selectedQuizId = null;
        }
        if (! $selectedQuizId) {
            $selectedQuizId = $matchingQuizOptions->sortByDesc('scheduled_at')->first()['id'] ?? null;
        }

        $applyStatisticsFilters = function ($query) use ($applyAcademicYear, $applySemester, $subjectId) {
            $applyAcademicYear($query);
            $applySemester($query);
            $query->when($subjectId, fn ($filteredQuery) => $filteredQuery->whereHas('quiz', fn ($quizQuery) => $quizQuery->where('subject_id', $subjectId)));

            return $query;
        };
        // Filter kuis hanya diterapkan bila pengguna benar-benar memilihnya.
        // Tanpa pilihan eksplisit, tabel menampilkan semua pengerjaan pada
        // periode/mapel terpilih agar riwayat tidak terpotong satu kuis saja.
        $explicitQuizId = $validated['quiz_id'] ?? null;
        $applyAttemptFilters = function ($query) use ($applyStatisticsFilters, $explicitQuizId) {
            $applyStatisticsFilters($query);
            $query->when($explicitQuizId, fn ($filteredQuery) => $filteredQuery->where('quiz_id', $explicitQuizId));

            return $query;
        };

        $baseQuery = QuizAttempt::where('student_id', $student->id)
            ->whereIn('status', ['submitted', 'grading_pending', 'completed'])
            ->when($statusFilter === 'pending', fn ($query) => $query->whereIn('status', ['submitted', 'grading_pending']))
            ->when(in_array($statusFilter, ['completed', 'graded'], true), fn ($query) => $query->where('status', 'completed'))
            ->with(['quiz.subject', 'quiz.teacher', 'quiz.schoolClass', 'remedialCode']);
        $applyAttemptFilters($baseQuery);

        $attempts = $baseQuery->orderByDesc('submitted_at')->paginate(12)->withQueryString();

        $gradedQuery = QuizAttempt::where('student_id', $student->id)
            ->where('status', 'completed')
            ->whereNotNull('final_score')
            ->whereHas('quiz', fn ($query) => $query->where('show_result', true))
            ->with(['quiz.subject', 'quiz.teacher'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');
        $applyStatisticsFilters($gradedQuery);
        $gradedAttempts = $gradedQuery
            ->get()
            ->unique('quiz_id')
            ->sortBy('submitted_at')
            ->values();

        $unpublishedQuery = QuizAttempt::where('student_id', $student->id)
            ->where('status', 'completed')
            ->whereNotNull('final_score')
            ->whereHas('quiz', fn ($query) => $query->where('show_result', false));
        $applyStatisticsFilters($unpublishedQuery);
        $unpublishedCount = $unpublishedQuery->count();

        $pendingQuery = QuizAttempt::where('student_id', $student->id)
            ->whereIn('status', ['submitted', 'grading_pending']);
        $applyStatisticsFilters($pendingQuery);
        $pendingCount = $pendingQuery->count();

        $averageScore = $gradedAttempts->isNotEmpty() ? $gradedAttempts->avg('final_score') : null;
        $highestScore = $gradedAttempts->isNotEmpty() ? $gradedAttempts->max('final_score') : null;
        $kkmFor = fn (QuizAttempt $attempt): int => $attempt->quiz?->teacher?->kkmValue() ?? 75;
        $passedCount = $gradedAttempts->filter(fn (QuizAttempt $attempt) => (float) $attempt->final_score >= $kkmFor($attempt))->count();
        $passRate = $gradedAttempts->isNotEmpty() ? ($passedCount / $gradedAttempts->count()) * 100 : null;
        $kkmValues = $gradedAttempts->map($kkmFor)->unique()->sort()->values();
        $kkmLabel = $kkmValues->count() === 1
            ? (string) $kkmValues->first()
            : ($kkmValues->isEmpty() ? '75' : $kkmValues->min().'–'.$kkmValues->max());

        // Sebaran nilai (histogram)
        $scoreDistribution = [
            '0–59' => 0,
            '60–74' => 0,
            '75–84' => 0,
            '85–100' => 0,
        ];
        foreach ($gradedAttempts as $attempt) {
            $sc = (float) $attempt->final_score;
            $range = match (true) {
                $sc < 60 => '0–59',
                $sc < 75 => '60–74',
                $sc < 85 => '75–84',
                default => '85–100',
            };
            $scoreDistribution[$range]++;
        }
        $maxDistribution = max(1, max($scoreDistribution));

        // Tren nilai (hingga 6 kuis terakhir)
        $recentAttempts = $gradedAttempts->take(-6)->values();
        $trendData = $recentAttempts->map(function (QuizAttempt $attempt, int $index) use ($kkmFor) {
            $quizTitle = $attempt->quiz?->title ?? 'Kuis';
            $subjectName = $attempt->quiz?->subject?->name ?? 'Mapel';
            $score = (float) $attempt->final_score;
            $kkm = $kkmFor($attempt);

            return [
                'index' => $index + 1,
                'quiz_id' => $attempt->quiz_id,
                'label' => 'Kuis '.($index + 1),
                'short_title' => Str::limit($quizTitle, 16),
                'full_title' => $quizTitle.' ('.$subjectName.')',
                'score' => $score,
                'formatted_score' => number_format($score, 1, ',', '.'),
                'kkm' => $kkm,
                'is_passed' => $score >= $kkm,
            ];
        });

        return view('siswa.quiz.results-history', compact(
            'attempts',
            'averageScore',
            'highestScore',
            'passedCount',
            'kkmLabel',
            'passRate',
            'gradedAttempts',
            'unpublishedCount',
            'pendingCount',
            'scoreDistribution',
            'maxDistribution',
            'trendData',
            'quizOptions',
            'selectedQuizId',
            'subjectOptions',
            'subjectId',
            'academicYearOptions',
            'selectedAcademicYearId',
            'semesterOptions',
            'selectedSemesterId'
        ));
    }

    /**
     * Halaman Jadwal & Kalender Kuis Siswa.
     */
    public function schedule(Request $request): View
    {
        $student = Auth::user();
        $semester = Semester::current();
        $classIds = $semester
            ? $student->classEnrollments()->where('semester_id', $semester->id)->pluck('class_id')
            : $student->classes()->pluck('classes.id');
        $now = Carbon::now();
        $subjectId = $request->query('subject');

        $quizzesQuery = Quiz::whereIn('class_id', $classIds)
            ->when($semester, fn ($query) => $query->where(function ($periodQuery) use ($semester) {
                $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $semester->id))
                    ->orWhere(function ($legacyQuery) use ($semester) {
                        $legacyQuery->whereNull('class_subject_id')
                            ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id));
                    });
            }))
            ->where('status', 'published')
            ->where('end_time', '>=', $now->copy()->subDay())
            ->with(['subject', 'teacher', 'schoolClass'])
            ->withCount('questions');

        if ($subjectId) {
            $quizzesQuery->where('subject_id', $subjectId);
        }

        $quizzes = $quizzesQuery->orderBy('start_time')->get();

        $myAttempts = QuizAttempt::where('student_id', $student->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->orderBy('id')
            ->get()
            ->keyBy('quiz_id');

        // Klasifikasikan setiap kuis tepat satu kategori. Kuis yang sudah dimulai
        // sebelum minggu ini tetapi masih berlangsung tetap masuk "Minggu ini".
        $finishedQuizzes = $quizzes->filter(fn (Quiz $quiz) => $quiz->end_time->isPast());
        $activeQuizzes = $quizzes->reject(fn (Quiz $quiz) => $quiz->end_time->isPast());

        $endOfWeek = $now->copy()->endOfWeek();

        $todayQuizzes = $activeQuizzes->filter(fn (Quiz $quiz) => $quiz->start_time->isToday());
        $thisWeekQuizzes = $activeQuizzes->filter(
            fn (Quiz $quiz) => ! $quiz->start_time->isToday() && $quiz->start_time->lte($endOfWeek)
        );
        $futureQuizzes = $activeQuizzes->filter(fn (Quiz $quiz) => $quiz->start_time->gt($endOfWeek));

        $subjectsQuery = Quiz::whereIn('class_id', $classIds)
            ->where('status', 'published')
            ->when($semester, fn ($query) => $query->where(function ($periodQuery) use ($semester) {
                $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $semester->id))
                    ->orWhere(function ($legacyQuery) use ($semester) {
                        $legacyQuery->whereNull('class_subject_id')
                            ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id));
                    });
            }))
            ->with('subject');
        $subjects = $subjectsQuery->get()
            ->pluck('subject')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        return view('siswa.quiz.schedule', compact(
            'todayQuizzes',
            'thisWeekQuizzes',
            'futureQuizzes',
            'finishedQuizzes',
            'subjects',
            'subjectId',
            'myAttempts'
        ));
    }

    private function paginateCollection(Collection $items, int $perPage, Request $request): LengthAwarePaginator
    {
        $page = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }
}
