@extends('layouts.app', ['title' => 'Tahun Ajaran'])

@section('content')
<div class="space-y-5">
    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Administrator</p>
            <h1 class="page-header-title">Tahun ajaran</h1>
            <p class="page-header-desc">Kelola periode tahun ajaran dan semester. Data lama tetap terhubung ke periode hasil migrasi.</p>
        </div>
        <a href="{{ route('admin.academic-years.create') }}" class="btn btn-primary">Tambah tahun ajaran</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif

    <div class="grid gap-4 md:grid-cols-2">
        @forelse($academicYears as $academicYear)
            <section class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-extrabold text-slate-800">{{ $academicYear->name }}</h2>
                            @if($academicYear->is_active)<span class="badge badge-green">Tahun aktif</span>@endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $academicYear->starts_on?->translatedFormat('d M Y') ?? 'Tanggal mulai belum diatur' }}
                            – {{ $academicYear->ends_on?->translatedFormat('d M Y') ?? 'tanggal akhir belum diatur' }}
                        </p>
                    </div>
                    <a href="{{ route('admin.academic-years.edit', $academicYear) }}" class="text-xs font-semibold text-emerald-800">Edit</a>
                </div>
                <div class="mt-4 border-t border-slate-100 pt-3">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Semester ({{ $academicYear->semesters_count }})</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($academicYear->semesters as $semester)
                            <span class="badge {{ $semester->is_active ? 'badge-green' : 'badge-slate' }}">
                                {{ $semester->name }}{{ $semester->is_active ? ' • Aktif' : '' }}
                            </span>
                        @endforeach
                        @if($academicYear->semesters->isEmpty())<span class="text-xs text-slate-400">Belum ada semester</span>@endif
                    </div>
                    <a href="{{ route('admin.semesters.index') }}" class="mt-3 inline-block text-xs font-semibold text-emerald-800">Kelola semester →</a>
                </div>
            </section>
        @empty
            <div class="card empty-state md:col-span-2">Belum ada tahun ajaran.</div>
        @endforelse
    </div>
</div>
@endsection