<?php

namespace App\Services;

use App\Models\Quiz;

class QuestionWeightBalancer
{
    /**
     * Bagi bobot nilai kuis (PG dan esai) secara merata ke seluruh butir soal
     * pada masing-masing jenis, termasuk soal yang sudah ada di kuis.
     *
     * @param  array<int, array<string, mixed>>  $questions
     * @return array<int, array<string, mixed>>
     */
    public function withBalancedWeights(Quiz $quiz, array $questions): array
    {
        $existingMc = $quiz->questions()->where('type', 'multiple_choice')->count();
        $existingEssay = $quiz->questions()->where('type', 'essay')->count();

        $importedMc = count(array_filter($questions, fn ($question) => ($question['type'] ?? null) === 'multiple_choice'));
        $importedEssay = count(array_filter($questions, fn ($question) => ($question['type'] ?? null) === 'essay'));

        [$mcTotal, $essayTotal] = $this->effectiveWeights(
            $quiz,
            $existingMc + $importedMc,
            $existingEssay + $importedEssay
        );

        $mcWeights = $this->split($mcTotal, $existingMc + $importedMc);
        $essayWeights = $this->split($essayTotal, $existingEssay + $importedEssay);

        $mcCursor = $existingMc;
        $essayCursor = $existingEssay;

        foreach ($questions as &$question) {
            if (($question['type'] ?? null) === 'multiple_choice') {
                $question['score_weight'] = $mcWeights[$mcCursor] ?? 0.0;
                $mcCursor++;
            } else {
                $question['score_weight'] = $essayWeights[$essayCursor] ?? 0.0;
                $essayCursor++;
            }
        }

        unset($question);

        return $questions;
    }

    /**
     * Sesuaikan ulang bobot seluruh butir soal pada kuis agar totalnya
     * mengikuti pembagian bobot PG dan esai yang diatur saat membuat kuis.
     */
    public function rebalance(Quiz $quiz): void
    {
        $grouped = $quiz->questions()->orderBy('id')->get()->groupBy('type');
        $mcCount = $grouped->get('multiple_choice', collect())->count();
        $essayCount = $grouped->get('essay', collect())->count();

        [$mcTotal, $essayTotal] = $this->effectiveWeights($quiz, $mcCount, $essayCount);

        // Saat kuis hanya punya satu jenis soal, bobot kuis ikut disesuaikan
        // agar tidak ada bobot 0% pada jenis soal yang tidak ada.
        if ((float) $quiz->weight_mc !== $mcTotal || (float) $quiz->weight_essay !== $essayTotal) {
            $quiz->update([
                'weight_mc'    => $mcTotal,
                'weight_essay' => $essayTotal,
            ]);
        }

        foreach ([
            'multiple_choice' => $mcTotal,
            'essay'           => $essayTotal,
        ] as $type => $totalWeight) {
            $questions = $grouped->get($type, collect())->values();
            $weights = $this->split($totalWeight, $questions->count());

            foreach ($questions as $index => $question) {
                $question->update(['score_weight' => $weights[$index] ?? 0.0]);
            }
        }
    }

    /**
     * Tentukan bobot efektif berdasarkan jenis soal yang tersedia.
     * Kuis dengan satu jenis soal memakai 100% untuk jenis tersebut.
     * Saat kedua jenis mulai ada setelah sebelumnya 100/0, bagi 50/50.
     *
     * @return array{0: float, 1: float}
     */
    private function effectiveWeights(Quiz $quiz, int $mcCount, int $essayCount): array
    {
        if ($mcCount > 0 && $essayCount === 0) {
            return [100.0, 0.0];
        }

        if ($essayCount > 0 && $mcCount === 0) {
            return [0.0, 100.0];
        }

        $mc = (float) $quiz->weight_mc;
        $essay = (float) $quiz->weight_essay;

        // Saat soal esai mulai ditambahkan ke kuis yang sebelumnya hanya punya
        // PG (bobot PG 100% / Esai 0%), pembagiannya direset 50/50 agar soal
        // esai tidak mendapat bobot 0. Berlaku juga sebaliknya.
        if ($mcCount > 0 && $essayCount > 0 && ($mc <= 0 || $essay <= 0)) {
            return [50.0, 50.0];
        }

        return [$mc, $essay];
    }

    /**
     * Bagi bobot secara merata. Selisih pembulatan diberikan ke butir terakhir
     * agar totalnya tetap sama dengan bobot kuis.
     *
     * @return array<int, float>
     */
    private function split(float $total, int $count): array
    {
        if ($count < 1) {
            return [];
        }

        $base = floor(($total / $count) * 100) / 100;
        $weights = array_fill(0, $count, $base);
        $weights[$count - 1] = round($total - ($base * ($count - 1)), 2);

        return $weights;
    }
}
