@extends('layouts.app', ['title' => 'Audit Aktivitas'])

@section('content')
<div class="space-y-5">
    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang admin</p>
            <h1 class="page-header-title">Audit aktivitas</h1>
            <p class="page-header-desc">Jejak perubahan penting: login, nilai, penghapusan data, dan tindakan administratif lainnya.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">Kembali ke dashboard</a>
    </div>

    <form action="{{ route('admin.activity.index') }}" method="GET" class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <div>
            <label for="action" class="form-label">Jenis aktivitas</label>
            <select id="action" name="action" class="form-select">
                <option value="">Semua aktivitas</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="user_id" class="form-label">Pengguna</label>
            <select id="user_id" name="user_id" class="form-select">
                <option value="">Semua pengguna</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }} ({{ $user->role }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="form-label">Dari tanggal</label>
            <input type="date" id="from" name="from" value="{{ request('from') }}" class="form-input">
        </div>
        <div>
            <label for="to" class="form-label">Sampai tanggal</label>
            <input type="date" id="to" name="to" value="{{ request('to') }}" class="form-input">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary flex-1">Terapkan</button>
            @if(request()->hasAny(['action', 'user_id', 'from', 'to']))
                <a href="{{ route('admin.activity.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="card overflow-hidden !rounded-xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="section-title !text-[15px]">Riwayat aktivitas</h2>
                <p class="mt-1 text-[10px] text-slate-400">{{ $logs->total() }} catatan ditemukan.</p>
            </div>
        </div>

        @if($logs->isEmpty())
            <div class="empty-state">
                <p class="font-semibold text-slate-600">Belum ada aktivitas yang cocok.</p>
                <p class="max-w-md text-xs text-slate-400">Coba ubah filter atau lakukan tindakan yang ingin diaudit.</p>
            </div>
        @else
            <div class="table-scroll" role="region" aria-label="Tabel audit aktivitas" tabindex="0">
                <table class="data-table min-w-[980px]">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>Deskripsi</th>
                            <th>Objek</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap text-xs text-slate-500">
                                    {{ $log->created_at->format('d/m/Y H:i:s') }}
                                </td>
                                <td>
                                    @if($log->user)
                                        <p class="text-xs font-semibold text-slate-800">{{ $log->user->name }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $log->user->role }}</p>
                                    @else
                                        <span class="text-xs text-slate-400">Sistem / tamu</span>
                                    @endif
                                </td>
                                <td><span class="badge badge-slate font-mono !text-[10px]">{{ $log->action }}</span></td>
                                <td class="max-w-md text-xs leading-relaxed text-slate-600">{{ $log->description }}</td>
                                <td class="text-[11px] text-slate-500">{{ $log->subjectLabel() }}</td>
                                <td class="font-mono text-[10px] text-slate-400">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
