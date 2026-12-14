<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'app:backup-database {--keep=14 : Jumlah file backup terbaru yang disimpan}';

    protected $description = 'Membuat cadangan database ke storage/app/backups';

    public function handle(DatabaseBackupService $backups): int
    {
        try {
            $result = $backups->create((int) $this->option('keep'));
        } catch (Throwable $exception) {
            $this->error('Backup gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup berhasil: '.$result['filename'].' ('.$this->humanSize($result['size']).')');

        return self::SUCCESS;
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / 1024 / 1024, 1, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
