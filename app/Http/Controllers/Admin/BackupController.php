<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(DatabaseBackupService $backups): View
    {
        return view('admin.backups.index', [
            'backups' => $backups->list(),
            'directory' => $backups->backupDirectory(),
        ]);
    }

    public function create(DatabaseBackupService $backups): RedirectResponse
    {
        try {
            $result = $backups->create();
        } catch (Throwable $exception) {
            return back()->with('error', 'Backup gagal dibuat: '.$exception->getMessage());
        }

        AuditLogger::log('backup.create', 'Membuat cadangan database '.$result['filename'].'.', properties: [
            'filename' => $result['filename'],
            'size' => $result['size'],
            'driver' => $result['driver'],
        ]);

        return redirect()->route('admin.backups.index')
            ->with('success', "Backup {$result['filename']} berhasil dibuat.");
    }

    public function download(Request $request, DatabaseBackupService $backups): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'string', 'max:255'],
        ]);

        $path = $backups->find($validated['file']);

        if ($path === null) {
            return back()->with('error', 'File backup tidak ditemukan.');
        }

        AuditLogger::log('backup.download', 'Mengunduh cadangan database '.basename($path).'.', properties: [
            'filename' => basename($path),
        ]);

        return Response::download($path, basename($path));
    }

    public function destroy(Request $request, DatabaseBackupService $backups): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'string', 'max:255'],
        ]);

        if (! $backups->delete($validated['file'])) {
            return back()->with('error', 'File backup tidak ditemukan atau gagal dihapus.');
        }

        AuditLogger::log('backup.delete', 'Menghapus cadangan database '.$validated['file'].'.', properties: [
            'filename' => $validated['file'],
        ]);

        return redirect()->route('admin.backups.index')
            ->with('success', 'File backup berhasil dihapus.');
    }
}
