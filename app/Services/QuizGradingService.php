<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\StudentAnswer;
use Illuminate\Support\Facades\DB;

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
                    'is_correct'   => $isCorrect,
                    'score_earned' => $scoreEarned,
                ]);
            } elseif ($answer) {
                $answer->update([
                    'is_correct'   => false,
                    'score_earned' => 0.00,
                ]);
            } else {
                // Jawaban kosong (tidak dijawab siswa)
                StudentAnswer::create([
                    'quiz_attempt_id'    => $attempt->id,
                    'question_id'        => $question->id,
                    'selected_option_id' => null,
                    'is_correct'         => false,
                    'score_earned'       => 0.00,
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

        $totalMaxMc = (float) $mcQuestions->sum('score_weight');
        $totalMaxEssay = (float) $essayQuestions->sum('score_weight');

        // 1. Hitung Poin PG yang diperoleh
        $mcEarned = 0.00;
        if ($totalMaxMc > 0) {
            $mcEarned = (float) StudentAnswer::where('quiz_attempt_id', $attempt->id)
                ->whereIn('question_id', $mcQuestions->pluck('id'))
                ->sum('score_earned');
        }

        // 2. Hitung kontribusi PG (skala 0 - bobot_mc)
        $mcWeightedScore = 0.00;
        if ($totalMaxMc > 0 && $quiz->weight_mc > 0) {
            $mcWeightedScore = ($mcEarned / $totalMaxMc) * $quiz->weight_mc;
        }

        // 3. Periksa status penilaian Esai
        $hasEssay = $essayQuestions->count() > 0 && $quiz->weight_essay > 0;
        $allEssaysGraded = true;
        $essayEarned = 0.00;

        if ($hasEssay) {
            foreach ($essayQuestions as $eq) {
                $ans = StudentAnswer::where('quiz_attempt_id', $attempt->id)
                    ->where('question_id', $eq->id)
                    ->with('essayGrade')
                    ->first();

                if (!$ans || !$ans->essayGrade) {
                    $allEssaysGraded = false;
                } else {
                    $essayEarned += (float) $ans->essayGrade->score;
                }
            }
        }

        // 4. Update status dan skor attempt
        if ($hasEssay && !$allEssaysGraded) {
            // Masih ada esai yang belum dinilai guru (PRD Bagian 4.4 & 6.4)
            $attempt->update([
                'status'      => 'grading_pending',
                'mc_score'    => round($mcWeightedScore, 2),
                'essay_score' => null,
                'final_score' => null, // Jangan tampilkan sebagai nilai final jika belum selesai
            ]);
        } else {
            // Semua komponen selesai dinilai (atau kuis hanya pilihan ganda)
            $essayWeightedScore = 0.00;
            if ($hasEssay && $totalMaxEssay > 0) {
                $essayWeightedScore = ($essayEarned / $totalMaxEssay) * $quiz->weight_essay;
            }

            $finalScore = $mcWeightedScore + $essayWeightedScore;

            $attempt->update([
                'status'      => 'completed',
                'mc_score'    => round($mcWeightedScore, 2),
                'essay_score' => $hasEssay ? round($essayWeightedScore, 2) : 0.00,
                'final_score' => round($finalScore, 2),
            ]);
        }
    }
}

