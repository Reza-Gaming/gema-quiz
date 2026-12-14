<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentAnswer;

class QuizGradingService
{
    /**
     * Menilai otomatis jawaban pilihan ganda pada attempt
     */
    public function gradeMultipleChoice(QuizAttempt $attempt): void
    {
        $quiz = $attempt->quiz;
        $mcQuestions = $quiz->questions()
            ->where('type', 'multiple_choice')
            ->with('correctOption')
            ->get();

        foreach ($mcQuestions as $question) {
            $answer = StudentAnswer::where('quiz_attempt_id', $attempt->id)
                ->where('question_id', $question->id)
                ->first();

            $correctOptionId = $question->correctOption?->id;

            if ($answer && $answer->selected_option_id) {
                $isCorrect = ($answer->selected_option_id == $correctOptionId);
                $scoreEarned = $isCorrect ? (float) $question->score_weight : 0.00;

                $answer->update([
                    'is_correct' => $isCorrect,
                    'score_earned' => $scoreEarned,
                ]);
            } elseif ($answer) {
                $answer->update([
                    'is_correct' => false,
                    'score_earned' => 0.00,
                ]);
            } else {
                // Jawaban kosong (tidak dijawab siswa)
                StudentAnswer::create([
                    'quiz_attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                    'selected_option_id' => null,
                    'is_correct' => false,
                    'score_earned' => 0.00,
                ]);
            }
        }
    }

    /**
     * Menghitung nilai perolehan PG, nilai esai, dan nilai akhir sesuai formula PRD Bagian 6.4
     *
     * Rumus:
     * Nilai Akhir = (Poin PG diperoleh / Poin maks PG * Bobot PG) + (Poin esai diperoleh / Poin maks esai * Bobot esai)
     */
    public function calculateFinalScore(QuizAttempt $attempt): void
    {
        $quiz = $attempt->quiz;

        $mcQuestions = $quiz->questions()->where('type', 'multiple_choice')->get();
        $essayQuestions = $quiz->questions()->where('type', 'essay')->get();
        $limits = $this->componentScoreLimits($quiz, $mcQuestions->isNotEmpty(), $essayQuestions->isNotEmpty());

        $totalMaxMc = (float) $mcQuestions->sum('score_weight');
        $totalMaxEssay = (float) $essayQuestions->sum('score_weight');
        $hasMc = $limits['has_mc'];
        $hasEssay = $limits['has_essay'];
        $mcMaxScore = $limits['mc'];
        $essayMaxScore = $limits['essay'];

        // 1. Hitung Poin PG yang diperoleh
        $mcEarned = 0.00;
        if ($totalMaxMc > 0) {
            $mcEarned = (float) StudentAnswer::where('quiz_attempt_id', $attempt->id)
                ->whereIn('question_id', $mcQuestions->pluck('id'))
                ->sum('score_earned');
        }

        // 2. Hitung kontribusi PG pada skala 0 - 100
        $mcWeightedScore = 0.00;
        if ($hasMc && $totalMaxMc > 0) {
            $mcWeightedScore = ($mcEarned / $totalMaxMc) * $mcMaxScore;
        }
        if ($attempt->mc_score_override !== null) {
            $mcWeightedScore = min($mcMaxScore, max(0, (float) $attempt->mc_score_override));
        }

        // 3. Periksa status penilaian Esai
        $allEssaysGraded = true;
        $essayEarned = 0.00;

        if ($hasEssay) {
            $essayAnswers = StudentAnswer::where('quiz_attempt_id', $attempt->id)
                ->whereIn('question_id', $essayQuestions->pluck('id'))
                ->with('essayGrade')
                ->get()
                ->keyBy('question_id');

            foreach ($essayQuestions as $eq) {
                $ans = $essayAnswers->get($eq->id);

                if (! $ans || (trim((string) $ans->essay_answer) === '' && ! $ans->essayGrade)) {
                    // Jawaban kosong otomatis bernilai nol dan tidak memerlukan koreksi guru.
                    continue;
                }

                if (! $ans->essayGrade) {
                    $allEssaysGraded = false;
                } else {
                    $essayEarned += (float) $ans->essayGrade->score;
                }
            }
        }

        // 4. Update status dan skor attempt
        if ($hasEssay && ! $allEssaysGraded) {
            // Masih ada esai yang belum dinilai guru (PRD Bagian 4.4 & 6.4)
            $attempt->update([
                'status' => 'grading_pending',
                'mc_score' => round($mcWeightedScore, 2),
                'essay_score' => null,
                'final_score' => null, // Jangan tampilkan sebagai nilai final jika belum selesai
            ]);
        } else {
            // Semua komponen selesai dinilai (atau kuis hanya pilihan ganda)
            $essayWeightedScore = 0.00;
            if ($hasEssay && $totalMaxEssay > 0) {
                $essayWeightedScore = ($essayEarned / $totalMaxEssay) * $essayMaxScore;
            }
            if ($attempt->essay_score_override !== null) {
                $essayWeightedScore = min($essayMaxScore, max(0, (float) $attempt->essay_score_override));
            }

            $finalScore = $mcWeightedScore + $essayWeightedScore;

            $attempt->update([
                'status' => 'completed',
                'mc_score' => round($mcWeightedScore, 2),
                'essay_score' => $hasEssay ? round($essayWeightedScore, 2) : 0.00,
                'final_score' => round($finalScore, 2),
            ]);
        }
    }

    /**
     * @return array{mc: float, essay: float, has_mc: bool, has_essay: bool}
     */
    public function scoreLimitsForQuiz(Quiz $quiz): array
    {
        return $this->componentScoreLimits(
            $quiz,
            $quiz->questions()->where('type', 'multiple_choice')->exists(),
            $quiz->questions()->where('type', 'essay')->exists(),
        );
    }

    /**
     * @return array{mc: float, essay: float, has_mc: bool, has_essay: bool}
     */
    private function componentScoreLimits(Quiz $quiz, bool $hasMcQuestions, bool $hasEssayQuestions): array
    {
        $hasMc = $hasMcQuestions && (int) $quiz->weight_mc > 0;
        $hasEssay = $hasEssayQuestions && (int) $quiz->weight_essay > 0;
        $activeWeight = ($hasMc ? (int) $quiz->weight_mc : 0)
            + ($hasEssay ? (int) $quiz->weight_essay : 0);

        return [
            'mc' => $hasMc ? ($activeWeight > 0 ? ((int) $quiz->weight_mc / $activeWeight) * 100 : 100.0) : 0.0,
            'essay' => $hasEssay ? ($activeWeight > 0 ? ((int) $quiz->weight_essay / $activeWeight) * 100 : 100.0) : 0.0,
            'has_mc' => $hasMc,
            'has_essay' => $hasEssay,
        ];
    }
}
