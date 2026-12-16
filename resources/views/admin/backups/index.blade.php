@extends('layouts.app', ['title' => 'Backup Database'])

@section('content')
<div class="space-y-5">
    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang admin</p>
            <h1 class="page-header-title">Backup database</h1>
            <p class="page-header-desc">Unduh salinan database untuk penyimpanan luar, atau buat cadangan baru sebelum perubahan besar.</p>
        </div>
        <form action="{{ route('admin.backups.create') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary">Buat backup sekarang</button>
        </form>
    </div>

    <div class="card flex flex-col gap-2 p-4 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between">
        <p>
            Backup otomatis dijadwalkan setiap hari pukul <strong>01.00</strong> dan menyimpan maksimal 14 file terbaru.
        </p>
        <code class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[10px] text-slate-500">{{ $directory }}</code>
    </div>

    <div class="card overflow-hidden !rounded-xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="section-title !text-[15px]">Daftar backup</h2>
                <p class="mt-1 text-[10px] text-slate-400">{{ count($backups) }} file tersimpan.</p>
            </div>
        </div>

        @if(empty($backups))
            <div class="empty-state">
                <p class="font-semibold text-slate-600">Belum ada file backup.</p>
                <p class="max-w-md text-xs text-slate-400">Klik “Buat backup sekarang” untuk membuat cadangan pertama.</p>
            </div>
        @else
            <div class="table-scroll" role="region" aria-label="Daftar file backup" tabindex="0">
                <table class="data-table min-w-[720px]">
                    <thead>
                        <tr>
                            <th>Nama file</th>
                            <th>Ukuran</th>
                            <th>Dibuat</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($backups as $backup)
                            <tr>
                                <td class="font-mono text-[11px] text-slate-700">{{ $backup['filename'] }}</td>
                                <td class="text-xs text-slate-500">
                                    {{ $backup['size'] >= 1048576 ? number_format($backup['size'] / 1048576, 1, ',', '.') . ' MB' : number_format($backup['size'] / 1024, 1, ',', '.') . ' KB' }}
                                </td>
                                <td class="text-xs text-slate-500">{{ \Carbon\Carbon::createFromTimestamp($backup['modified'])->format('d/m/Y H:i') }}</td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.backups.download', ['file' => $backup['filename']]) }}" class="btn btn-secondary !px-3 !py-1.5 !text-[11px]">Unduh</a>
                                        <form action="{{ route('admin.backups.destroy') }}" method="POST"
                                              data-delete-backup-form="{{ $backup['filename'] }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="file" value="{{ $backup['filename'] }}">
                                            <button type="submit" class="btn btn-danger !px-3 !py-1.5 !text-[11px]">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <dialog id="backup-delete-dialog" class="confirm-dialog"
            aria-labelledby="backup-delete-title" aria-describedby="backup-delete-desc">
        <div class="confirm-dialog-card">
            <div class="confirm-dialog-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                </svg>
            </div>
            <h2 id="backup-delete-title" class="confirm-dialog-title">Hapus file backup?</h2>
            <p id="backup-delete-desc" class="confirm-dialog-text">
                File <strong data-backup-delete-name>backup ini</strong> akan dihapus permanen dan tidak bisa dikembalikan.
                Unduh dulu jika masih diperlukan.
            </p>
            <div class="confirm-dialog-actions">
                <button type="button" class="btn btn-secondary" data-backup-delete-cancel>Batal</button>
                <button type="button" class="btn btn-danger" data-backup-delete-confirm>Ya, hapus</button>
            </div>
        </div>
    </dialog>
</div>

<script nonce="{{ Vite::cspNonce() }}">
(function () {
    var dialog = document.getElementById('backup-delete-dialog');

    if (!dialog) {
        return;
    }

    var nameTarget = dialog.querySelector('[data-backup-delete-name]');
    var confirmButton = dialog.querySelector('[data-backup-delete-confirm]');
    var cancelButton = dialog.querySelector('[data-backup-delete-cancel]');
    var pendingForm = null;

    var openDialog = function () {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }

        if (cancelButton) {
            cancelButton.focus();
        }
    };

    var closeDialog = function () {
        pendingForm = null;

        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    };

    document.querySelectorAll('[data-delete-backup-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            pendingForm = form;

            if (nameTarget) {
                nameTarget.textContent = form.getAttribute('data-delete-backup-form') || 'backup ini';
            }

            openDialog();
        });
    });

    if (cancelButton) {
        cancelButton.addEventListener('click', closeDialog);
    }

    if (confirmButton) {
        confirmButton.addEventListener('click', function () {
            var form = pendingForm;
            pendingForm = null;

            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }

            if (form) {
                form.submit();
            }
        });
    }

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            closeDialog();
        }
    });

    dialog.addEventListener('cancel', function (event) {
        event.preventDefault();
        closeDialog();
    });
})();
</script>
@endsection
