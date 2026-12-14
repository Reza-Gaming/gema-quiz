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

        $quiz = $attempt->quiz;

        // Ambil soal beserta opsinya sesuai urutan pembuatan.
        $quizQuestions = $quiz->questions()->with('options')->orderBy('id')->get();

        if ($quizQuestions->isEmpty()) {
            return;
        }

        // Acak urutan soal dengan Fisher-Yates, kecuali guru menonaktifkannya.
        $orderedIds = $quiz->shuffle_questions
            ? $this->shuffle($quizQuestions->pluck('id')->all())
            : $quizQuestions->pluck('id')->all();

        $questionsById = $quizQuestions->keyBy('id');

        // Simpan ke attempt_questions dengan display_order 1..N.
        // Urutan opsi juga disimpan agar tetap konsisten saat halaman dimuat ulang.
        $records = [];
        $now = now();
        foreach ($orderedIds as $index => $questionId) {
            $optionIds = $questionsById->get($questionId)
                ?->options
                ->pluck('id')
                ->all() ?? [];

            $optionOrder = null;
            if (! empty($optionIds)) {
                $optionOrder = $quiz->shuffle_options
                    ? $this->shuffle($optionIds)
                    : $optionIds;
            }

            $records[] = [
                'quiz_attempt_id' => $attempt->id,
                'question_id'     => $questionId,
                'display_order'   => $index + 1,
                'option_order'    => $optionOrder === null ? null : json_encode($optionOrder),
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        AttemptQuestion::insert($records);
    }
}

