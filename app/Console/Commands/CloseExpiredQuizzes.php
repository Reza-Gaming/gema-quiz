<?php

namespace App\Console\Commands;

use App\Services\QuizLifecycleService;
use Illuminate\Console\Command;

class CloseExpiredQuizzes extends Command
{
    protected $signature = 'quizzes:close-expired';

    protected $description = 'Tutup otomatis kuis yang waktu aksesnya sudah berakhir';

    public function handle(QuizLifecycleService $lifecycle): int
    {
        $closed = $lifecycle->closeExpired();

        $this->info("{$closed} kuis ditutup otomatis.");

        return self::SUCCESS;
    }
}
