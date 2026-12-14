@extends('layouts.app', ['title' => 'Semester'])

@section('content')
<div class="space-y-5">
    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Administrator</p>
            <h1 class="page-header-title">Semester</h1>
            <p class="page-header-desc">Hanya satu semester yang aktif. Kuis dan penempatan baru mengikuti semester aktif.</p>
        </div>
        <a href="{{ route('admin.semesters.create') }}" class="btn btn-primary">Tambah semester</a>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif

    <div class="card overflow-hidden">
        <div class="table-scroll">
            <table class="data-table min-w-[760px]">
                <thead><tr><th>Tahun ajaran</th><th>Semester</th><th>Periode</th><th>Penempatan</th><th>Pengampu mapel</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse($semesters as $semester)
                        <tr>
                            <td class="font-semibold">{{ $semester->academicYear->name }}</td>
                            <td>{{ $semester->name }}</td>
                            <td class="text-xs text-slate-500">{{ $semester->starts_on?->format('d/m/Y') ?? '—' }} – {{ $semester->ends_on?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $semester->class_enrollments_count }}</td>
                            <td>{{ $semester->class_subjects_count }}</td>
                            <td>
                                @if($semester->is_active)<span class="badge badge-green">Aktif</span>
                                @else<span class="badge badge-slate">Arsip</span>@endif
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-3">
                                    @unless($semester->is_active)
                                        <form action="{{ route('admin.semesters.activate', $semester) }}" method="POST" data-confirm="Aktifkan {{ $semester->academicYear->name }} • {{ $semester->name }}?">
                                            @csrf<button class="text-xs font-semibold text-emerald-800" type="submit">Aktifkan</button>
                                        </form>
                                    @endunless
                                    <a class="text-xs font-semibold text-slate-600" href="{{ route('admin.semesters.edit', $semester) }}">Edit</a>
                                    <form action="{{ route('admin.semesters.destroy', $semester) }}" method="POST" data-confirm="Hapus semester ini?">
                                        @csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-sm text-slate-400">Belum ada semester.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection