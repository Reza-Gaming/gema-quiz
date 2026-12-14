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
                                        <form action="{{ route('admin.backups.destroy') }}" method="POST" data-confirm-submit="Hapus file backup ini?">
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
</div>
@endsection
