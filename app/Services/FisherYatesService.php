<?php

namespace App\Services;

use App\Models\AttemptQuestion;
use App\Models\QuizAttempt;

class FisherYatesService
{
    /**
     * Mengacak urutan array menggunakan algoritma Fisher-Yates (Knuth shuffle)
     * Kompleksitas O(n), unbiased permutation
     *
     * @param array $items
     * @return array
     */
    public function shuffle(array $items): array
    {
        $count = count($items);
        if ($count <= 1) {
            return $items;
        }

        // Re-index array secara berurutan
        $items = array_values($items);

        for ($i = $count - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $temp = $items[$i];
            $items[$i] = $items[$j];
            $items[$j] = $temp;
        }

        return $items;
    }

    /**
     * Memastikan attempt memiliki urutan soal teracak Fisher-Yates yang disimpan permanen di database.
     * Tidak akan mengacak ulang jika attempt sudah memiliki urutan soal (idempotent).
     *
     * @param QuizAttempt $attempt
     * @return void
     */
    public function initializeAttemptQuestions(QuizAttempt $attempt): void
    {
        // Jika sudah pernah dibuat, jangan diacak ulang (konsistensi attempt)
        if ($attempt->attemptQuestions()->exists()) {
            return;
        }

        // Ambil semua question_id dari kuis
        $questionIds = $attempt->quiz->questions()->pluck('id')->all();

        if (empty($questionIds)) {
            return;
        }

        // Acak dengan Fisher-Yates
        $shuffledIds = $this->shuffle($questionIds);

        // Simpan ke attempt_questions dengan display_order 1..N
        $records = [];
        $now = now();
        foreach ($shuffledIds as $index => $questionId) {
            $records[] = [
                'quiz_attempt_id' => $attempt->id,
                'question_id'     => $questionId,
                'display_order'   => $index + 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        AttemptQuestion::insert($records);
    }
}

