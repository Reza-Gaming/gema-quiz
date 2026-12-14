<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\QuizAttempt;
use App\Models\Subject;
use App\Services\SemesterFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function index(Request $request): View
    {
        $student = Auth::user();
        $validated = $request->validate([
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);
        $subjectId = $validated['subject_id'] ?? null;
        $semester = SemesterFilter::resolve($request);
        $semesterOptions = SemesterFilter::options();
        $selectedSemesterId = $semester?->id;

        $subjectOptionsQuery = $student->quizAttempts()
            ->whereHas('quiz')
            ->with('quiz.subject');
        SemesterFilter::constrainAttempts($subjectOptionsQuery, $semester);
        $subjectOptions = $subjectOptionsQuery->get()
            ->pluck('quiz.subject')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        $gradedAttemptsQuery = $student->quizAttempts()
            ->where('status', 'completed')
            ->whereNotNull('final_score')
            ->whereHas('quiz', fn ($query) => $query->where('show_result', true))
            ->when($subjectId, fn ($query) => $query->whereHas('quiz', fn ($quizQuery) => $quizQuery->where('subject_id', $subjectId)))
            ->with(['quiz.subject', 'quiz.teacher'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');
        SemesterFilter::constrainAttempts($gradedAttemptsQuery, $semester);
        $gradedAttempts = $gradedAttemptsQuery->get()
            // Ringkasan statistik memakai attempt terbaru per kuis agar nilai
            // remedial tidak menghitung kuis yang sama dua kali.
            ->unique('quiz_id')
            ->sortBy('submitted_at')
            ->values();

        $unpublishedQuery = $student->quizAttempts()
            ->where('status', 'completed')
            ->whereNotNull('final_score')
            ->whereHas('quiz', fn ($query) => $query->where('show_result', false))
            ->when($subjectId, fn ($query) => $query->whereHas('quiz', fn ($quizQuery) => $quizQuery->where('subject_id', $subjectId)));
        SemesterFilter::constrainAttempts($unpublishedQuery, $semester);
        $unpublishedCount = $unpublishedQuery->count();

        $pendingQuery = $student->quizAttempts()
            ->whereIn('status', ['submitted', 'grading_pending'])
            ->when($subjectId, fn ($query) => $query->whereHas('quiz', fn ($quizQuery) => $quizQuery->where('subject_id', $subjectId)));
        SemesterFilter::constrainAttempts($pendingQuery, $semester);
        $pendingCount = $pendingQuery->count();

        $scoreDistribution = [
            '0–59' => 0,
            '60–74' => 0,
            '75–84' => 0,
            '85–100' => 0,
        ];

        foreach ($gradedAttempts as $attempt) {
            $score = (float) $attempt->final_score;
            $range = match (true) {
                $score < 60 => '0–59',
                $score < 75 => '60–74',
                $score < 85 => '75–84',
                default => '85–100',
            };
            $scoreDistribution[$range]++;
        }

        $kkmFor = fn (QuizAttempt $attempt): int => $attempt->quiz?->teacher?->kkmValue() ?? 75;

        $passedCount = $gradedAttempts
            ->filter(fn (QuizAttempt $attempt) => (float) $attempt->final_score >= $kkmFor($attempt))
            ->count();
        $kkmValues = $gradedAttempts->map($kkmFor)->unique()->sort()->values();
        $kkm = $kkmValues->count() === 1 ? (int) $kkmValues->first() : null;
        $kkmLabel = $kkm !== null
            ? (string) $kkm
            : ($kkmValues->isEmpty() ? '75' : $kkmValues->min().'–'.$kkmValues->max());
        $kkmLine = $kkm ?? 75;
        $averageScore = $gradedAttempts->isNotEmpty() ? $gradedAttempts->avg('final_score') : null;
        $highestScore = $gradedAttempts->isNotEmpty() ? $gradedAttempts->max('final_score') : null;
        $passRate = $gradedAttempts->isNotEmpty()
            ? ($passedCount / $gradedAttempts->count()) * 100
            : null;
        $maxDistribution = max(1, max($scoreDistribution));

        $trendAttempts = $gradedAttempts->slice(-6)->values();
        $trendCount = $trendAttempts->count();
        $trendData = $trendAttempts->values()->map(function (QuizAttempt $attempt, int $index) use ($trendCount, $kkmFor) {
            $score = (float) $attempt->final_score;

            return [
                'id' => $attempt->id,
                'title' => $attempt->quiz->title,
                'subject' => $attempt->quiz->subject?->name ?? 'Mata pelajaran',
                'score' => $score,
                'passed' => $score >= $kkmFor($attempt),
                'x' => $trendCount === 1 ? 334 : 48 + ($index / ($trendCount - 1)) * 592,
                'y' => 24 + ((100 - $score) * 1.5),
                'date' => $attempt->submitted_at?->translatedFormat('d M Y') ?? 'Tanggal tidak tersedia',
            ];
        });
        $chartPoints = $trendData
            ->map(fn (array $point) => sprintf('%.1f,%.1f', $point['x'], $point['y']))
            ->implode(' ');

        return view('siswa.statistics', compact(
            'gradedAttempts',
            'subjectOptions',
            'subjectId',
            'unpublishedCount',
            'pendingCount',
            'scoreDistribution',
            'passedCount',
            'kkm',
            'kkmLabel',
            'kkmLine',
            'averageScore',
            'highestScore',
            'passRate',
            'maxDistribution',
            'trendData',
            'chartPoints',
            'semesterOptions',
            'selectedSemesterId'
        ));
    }
}
