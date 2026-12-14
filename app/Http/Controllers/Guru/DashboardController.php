<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\ClassEnrollment;
use App\Models\ClassSubject;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Semester;
use App\Models\StudentClass;
use App\Services\QuizGradingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected QuizGradingService $gradingService
    ) {}

    public function index(): View
    {
        $teacher = Auth::user();
        $semester = Semester::current();
        $periodLabel = $semester?->academicYear?->name
            ? $semester->academicYear->name.' • '.$semester->name
            : ($semester?->name ?? 'Periode berjalan');

        $applyPeriod = function ($query) use ($semester) {
            if ($semester) {
                $query->where(function ($periodQuery) use ($semester) {
                    $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $semester->id))
                        ->orWhere(function ($legacyQuery) use ($semester) {
                            $legacyQuery->whereNull('class_subject_id')
                                ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id));
                        });
                });
            }

            return $query;
        };

        $pendingQuizQuery = Quiz::where('teacher_id', $teacher->id);
        $applyPeriod($pendingQuizQuery);
        $pendingAttempts = QuizAttempt::whereIn('quiz_id', $pendingQuizQuery->select('id'))
            ->where('status', 'grading_pending')
            ->with(['answers.question', 'answers.essayGrade'])
            ->get();

        foreach ($pendingAttempts as $attempt) {
            $hasUngradedEssay = $attempt->answers->contains(fn ($answer) => $answer->question?->type === 'essay'
                && trim((string) $answer->essay_answer) !== ''
                && ! $answer->essayGrade);

            if (! $hasUngradedEssay) {
                $this->gradingService->calculateFinalScore($attempt);
            }
        }

        $quizQuery = Quiz::where('teacher_id', $teacher->id);
        $applyPeriod($quizQuery);
        $quizzes = $quizQuery
            ->with(['subject', 'schoolClass', 'classSubject'])
            ->withCount(['questions', 'attempts'])
            ->latest()
            ->get();

        $completedScoresByQuiz = QuizAttempt::whereIn('quiz_id', $quizzes->modelKeys())
            ->where('status', 'completed')
            ->whereNotNull('final_score')
            ->get(['quiz_id', 'student_id', 'final_score'])
            ->groupBy('quiz_id');

        $enrolledStudentsByClass = $semester
            ? ClassEnrollment::where('semester_id', $semester->id)->with('student')->get()
                ->groupBy('class_id')
                ->map(fn ($enrollments) => $enrollments->pluck('student')->filter()->values())
            : collect();

        $legacyStudentsByClass = StudentClass::with('student')->get()
            ->groupBy('class_id')
            ->map(fn ($memberships) => $memberships->pluck('student')->filter()->values());

        $studentsForClass = function ($classId) use ($enrolledStudentsByClass, $legacyStudentsByClass) {
            $students = $enrolledStudentsByClass->get($classId);

            if (! $students || $students->isEmpty()) {
                $students = $legacyStudentsByClass->get($classId);
            }

            return $students ? $students->unique('id')->values() : collect();
        };

        $assignmentQuery = ClassSubject::where('teacher_id', $teacher->id)
            ->with('classroom:id,name');

        if ($semester) {
            $assignmentQuery->where('semester_id', $semester->id);
        }

        $taughtClasses = $assignmentQuery->get()
            ->groupBy('class_id')
            ->map(function ($assignments, $classId) {
                return [
                    'id' => (int) $classId,
                    'name' => $assignments->first()->classroom?->name ?? 'Kelas',
                    'subject_count' => $assignments->pluck('subject_id')->unique()->count(),
                ];
            })
            ->values();

        if ($taughtClasses->isEmpty()) {
            $taughtClasses = $quizzes->groupBy('class_id')
                ->map(function ($classQuizzes, $classId) {
                    return [
                        'id' => (int) $classId,
                        'name' => $classQuizzes->first()->schoolClass?->name ?? 'Kelas',
                        'subject_count' => 0,
                    ];
                })
                ->values();
        }

        $classAverages = $taughtClasses->mapWithKeys(function (array $class) use ($quizzes, $studentsForClass, $completedScoresByQuiz) {
            $students = $studentsForClass($class['id']);
            $entry = [
                'id' => $class['id'],
                'name' => $class['name'],
                'subject_count' => $class['subject_count'],
                'student_count' => $students->count(),
                'score_total' => 0.0,
                'score_count' => 0,
                'quiz_count' => 0,
            ];

            foreach ($quizzes->where('class_id', $class['id']) as $quiz) {
                if ($students->isEmpty()) {
                    continue;
                }

                $quizScores = $completedScoresByQuiz->get($quiz->id, collect())
                    ->whereIn('student_id', $students->pluck('id'));

                if ($quizScores->isEmpty()) {
                    continue;
                }

                $scoresByStudent = $quizScores->keyBy('student_id');
                $quizScoreTotal = $students->sum(
                    fn ($student) => (float) ($scoresByStudent->get($student->id)?->final_score ?? 0)
                );

                $entry['score_total'] += $quizScoreTotal;
                $entry['score_count'] += $students->count();
                $entry['quiz_count']++;
            }

            return [$class['id'] => $entry];
        });

        $classAverageOptions = $classAverages
            ->map(function (array $classAverage) {
                $average = $classAverage['score_count'] > 0
                    ? $classAverage['score_total'] / $classAverage['score_count']
                    : 0.0;

                return [
                    'id' => $classAverage['id'],
                    'name' => $classAverage['name'],
                    'subject_count' => $classAverage['subject_count'],
                    'student_count' => $classAverage['student_count'],
                    'quiz_count' => $classAverage['quiz_count'],
                    'average_score' => $average,
                    'average_label' => number_format($average, 1, ',', '.'),
                    'has_scores' => $classAverage['score_count'] > 0,
                ];
            })
            ->sortBy('name')
            ->values();

        $classesWithStudents = $classAverageOptions->filter(fn (array $option) => $option['student_count'] > 0);
        $averageScore = $classesWithStudents->isNotEmpty()
            ? $classesWithStudents->avg('average_score')
            : null;

        $totalAverage = (float) $classesWithStudents->sum('average_score');
        $palette = ['#17664e', '#2f9e75', '#54b98d', '#8ed0a9', '#0f766e', '#14b8a6', '#65a30d', '#a3e635'];
        $circumference = 2 * M_PI * 72;
        $offset = 0.0;
        $colorIndex = 0;

        $classAverageOptions = $classAverageOptions->map(function (array $option) use (&$offset, &$colorIndex, $totalAverage, $circumference, $palette) {
            $share = $totalAverage > 0
                ? ((float) $option['average_score'] / $totalAverage) * 100
                : 0.0;
            $dash = ($share / 100) * $circumference;
            $visibleDash = max(0, $dash - ($dash > 2 ? 2 : 0));

            $slice = [
                'share' => round($share, 2),
                'share_label' => number_format($share, 1, ',', '.'),
                'color' => $palette[$colorIndex % count($palette)],
                'slice_dash' => number_format($visibleDash, 2, '.', ''),
                'slice_gap' => number_format($circumference - $visibleDash, 2, '.', ''),
                'slice_offset' => number_format(-($offset / 100) * $circumference, 2, '.', ''),
            ];

            $offset += $share;
            $colorIndex++;

            return array_merge($option, $slice);
        });

        // Cari attempts yang masih butuh penilaian esai (status 'grading_pending')
        $pendingGradingAttempts = QuizAttempt::whereIn('quiz_id', $quizzes->modelKeys())
            ->where('status', 'grading_pending')
            ->with(['quiz', 'student'])
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'total_quizzes' => $quizzes->count(),
            'active_quizzes' => $quizzes->where('status', 'published')->count(),
            'pending_gradings' => QuizAttempt::whereIn('quiz_id', $quizzes->modelKeys())->where('status', 'grading_pending')->count(),
            'completed_attempts' => QuizAttempt::whereIn('quiz_id', $quizzes->modelKeys())->where('status', 'completed')->count(),
            'average_score' => $averageScore,
            'taught_classes' => $classAverageOptions->count(),
        ];

        return view('guru.dashboard', compact(
            'stats',
            'quizzes',
            'pendingGradingAttempts',
            'classAverageOptions',
            'periodLabel'
        ));
    }
}
