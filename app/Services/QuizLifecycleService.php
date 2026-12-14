<?php

namespace App\Services;

use App\Models\Quiz;

class QuizLifecycleService
{
    /**
     * Tutup otomatis kuis yang masa aksesnya sudah berakhir.
     * Hanya kuis berstatus published yang diubah agar draft tidak tersentuh.
     */
    public function closeExpired(): int
    {
        return Quiz::query()
            ->where('status', 'published')
            ->where('end_time', '<', now())
            ->update(['status' => 'closed']);
    }
}
