<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminBackupDeleteConfirmTest extends TestCase
{
    use RefreshDatabase;

    private ?string $backupPath = null;

    protected function tearDown(): void
    {
        if ($this->backupPath !== null && is_file($this->backupPath)) {
            @unlink($this->backupPath);
        }

        parent::tearDown();
    }

    public function test_backup_delete_uses_confirmation_dialog(): void
    {
        $admin = User::create([
            'name' => 'Administrator Backup',
            'username' => 'admin-backup-confirm',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $directory = storage_path('app/backups');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = 'backup-20260101-010101.sql';
        $this->backupPath = $directory.DIRECTORY_SEPARATOR.$filename;
        file_put_contents($this->backupPath, '-- dummy backup');

        $this->actingAs($admin)
            ->get(route('admin.backups.index'))
            ->assertOk()
            ->assertSee('id="backup-delete-dialog"', false)
            ->assertSee('data-delete-backup-form="'.$filename.'"', false)
            ->assertSee('data-backup-delete-confirm', false)
            ->assertSee('Ya, hapus')
            ->assertDontSee('data-confirm-submit', false);
    }
}
