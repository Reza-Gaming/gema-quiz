<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseBackupService
{
    public function backupDirectory(): string
    {
        $directory = storage_path('app/backups');

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Folder backup tidak dapat dibuat.');
        }

        return $directory;
    }

    /**
     * @return array{path: string, filename: string, size: int, driver: string}
     */
    public function create(int $keep = 14): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $directory = $this->backupDirectory();
        $filename = 'backup-'.now()->format('Ymd-His').($driver === 'sqlite' ? '.sqlite' : '.sql');
        $path = $directory.DIRECTORY_SEPARATOR.$filename;

        if ($driver === 'sqlite') {
            $databasePath = $connection->getDatabaseName();
            if (! is_file($databasePath) || ! copy($databasePath, $path)) {
                throw new RuntimeException('File database SQLite tidak dapat disalin.');
            }
        } else {
            $this->dumpSql($connection->getPdo(), $driver, $path);
        }

        $this->prune($keep);

        return [
            'path' => $path,
            'filename' => $filename,
            'size' => (int) filesize($path),
            'driver' => $driver,
        ];
    }

    /**
     * @return array<int, array{filename: string, size: int, modified: int}>
     */
    public function list(): array
    {
        $directory = $this->backupDirectory();
        $files = glob($directory.DIRECTORY_SEPARATOR.'backup-*') ?: [];

        usort($files, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        return array_map(fn (string $file) => [
            'filename' => basename($file),
            'size' => (int) filesize($file),
            'modified' => (int) filemtime($file),
        ], $files);
    }

    public function find(string $filename): ?string
    {
        if (basename($filename) !== $filename || ! str_starts_with($filename, 'backup-')) {
            return null;
        }

        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.$filename;

        return is_file($path) ? $path : null;
    }

    public function delete(string $filename): bool
    {
        $path = $this->find($filename);

        return $path !== null && unlink($path);
    }

    private function dumpSql(\PDO $pdo, string $driver, string $path): void
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('File backup tidak dapat dibuat.');
        }

        try {
            fwrite($handle, "-- Backup database GemaQuiz\n");
            fwrite($handle, '-- Dibuat: '.now()->format('Y-m-d H:i:s')."\n");
            fwrite($handle, '-- Driver: '.$driver."\n\n");

            if ($driver === 'mysql') {
                fwrite($handle, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
                $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            } elseif ($driver === 'pgsql') {
                $tables = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public'")->fetchAll(\PDO::FETCH_COLUMN);
            } else {
                $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_COLUMN);
            }

            foreach ($tables as $table) {
                $quotedTable = $this->quoteIdentifier((string) $table, $driver);
                fwrite($handle, "-- Tabel {$table}\n");

                if ($driver === 'mysql') {
                    $create = $pdo->query('SHOW CREATE TABLE '.$quotedTable)->fetch(\PDO::FETCH_NUM);
                    fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
                    fwrite($handle, $create[1].";\n\n");
                } elseif ($driver === 'pgsql') {
                    fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable} CASCADE;\n");
                }

                $statement = $pdo->query('SELECT * FROM '.$quotedTable);

                while ($row = $statement->fetch(\PDO::FETCH_ASSOC)) {
                    $columns = array_map(fn (string $column) => $this->quoteIdentifier($column, $driver), array_keys($row));
                    $values = array_map(fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value), array_values($row));
                    fwrite($handle, 'INSERT INTO '.$quotedTable.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n");
                }

                fwrite($handle, "\n");
            }

            if ($driver === 'mysql') {
                fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            }
        } finally {
            fclose($handle);
        }
    }

    private function quoteIdentifier(string $identifier, string $driver): string
    {
        return $driver === 'mysql'
            ? '`'.str_replace('`', '``', $identifier).'`'
            : '"'.str_replace('"', '""', $identifier).'"';
    }

    private function prune(int $keep): void
    {
        $files = glob($this->backupDirectory().DIRECTORY_SEPARATOR.'backup-*') ?: [];

        if (count($files) <= max(1, $keep)) {
            return;
        }

        usort($files, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        foreach (array_slice($files, max(1, $keep)) as $oldFile) {
            @unlink($oldFile);
        }
    }
}
