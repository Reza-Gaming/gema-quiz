@extends('layouts.app', ['title' => 'Kelola Kuis'])

@section('content')
<div class="space-y-5">

    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Guru</p>
            <h1 class="page-header-title">Kelola Kuis</h1>
            <p class="page-header-desc">Kelola ujian online, bank soal, dan jadwal pelaksanaan evaluasi.</p>
        </div>
        <a href="{{ route('guru.quizzes.create') }}" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Buat Kuis Baru
        </a>
    </div>

    <form action="{{ route('guru.quizzes.index') }}" method="GET" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
        @if(request()->has('semester_id'))
            <input type="hidden" name="semester_id" value="{{ request('semester_id') }}">
        @endif
        <div class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="class_id" class="form-label">Filter kelas</label>
                <select id="class_id" name="class_id" class="form-select">
                    <option value="">Semua kelas</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ (string) $selectedClassId === (string) $class->id ? 'selected' : '' }}>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="subject_id" class="form-label">Filter mata pelajaran</label>
                <select id="subject_id" name="subject_id" class="form-select">
                    <option value="">Semua mata pelajaran</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ (string) $selectedSubjectId === (string) $subject->id ? 'selected' : '' }}>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('guru.quizzes.index', request()->only('semester_id')) }}" class="btn btn-secondary !px-3 !py-2 !text-xs">Reset</a>
            <button type="submit" class="btn btn-primary !px-4 !py-2 !text-xs">Terapkan</button>
        </div>
    </form>

    @if($quizzes->isEmpty())
        <div class="card empty-state">
            <svg class="h-10 w-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            @if($selectedClassId || $selectedSubjectId)
                <p class="font-medium text-slate-500">Tidak ada kuis yang cocok dengan filter tersebut.</p>
            @else
                <p class="font-medium text-slate-500">Belum ada paket kuis. Gunakan tombol <span class="font-semibold text-[#17664e]">Buat Kuis Baru</span> di atas untuk memulai.</p>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach($quizzes as $quiz)
            <div class="card flex flex-col justify-between p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                <div>
                    {{-- Header row --}}
                    <div class="mb-3 flex items-start justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="badge badge-slate font-mono">{{ $quiz->subject->code }}</span>
                            <span class="badge badge-green">{{ $quiz->schoolClass->name }}</span>
                        </div>
                        @if($quiz->status === 'published')
                            <span class="badge badge-green flex-shrink-0">Terbit</span>
                        @elseif($quiz->status === 'closed')
                            <span class="badge badge-red flex-shrink-0">Ditutup</span>
                        @else
                            <span class="badge badge-slate flex-shrink-0">Draf</span>
                        @endif
                    </div>

                    {{-- Title --}}
                    <h3 class="font-bold text-slate-800 leading-snug">
                        <a href="{{ route('guru.quizzes.show', $quiz) }}" class="hover:text-brand-700 transition">{{ $quiz->title }}</a>
                    </h3>

                    @if($quiz->remedial_codes_count > 0)
                        <div class="mt-2">
                            <span class="badge badge-purple">Memiliki ujian susulan / remedial</span>
                        </div>
                    @endif

                    @if($quiz->instructions)
                    <p class="mt-1.5 text-xs text-slate-500 line-clamp-2">{{ $quiz->instructions }}</p>
                    @endif

                    {{-- Info grid --}}
                    <div class="mt-4 grid grid-cols-2 gap-2 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Durasi</span>
                            <span class="font-semibold text-slate-700">{{ $quiz->duration_minutes }} menit</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Bobot</span>
                            <span class="font-semibold text-slate-700">PG {{ $quiz->weight_mc }}% / Esai {{ $quiz->weight_essay }}%</span>
                        </div>
                        <div class="col-span-2 mt-1">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Jadwal Akses</span>
                            <span class="font-semibold text-slate-600">
                                {{ $quiz->start_time->format('d/m/Y H:i') }} &mdash; {{ $quiz->end_time->format('d/m/Y H:i') }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
                    <div class="flex items-center gap-3">
                        <span class="font-semibold text-slate-500">{{ $quiz->questions_count }} Soal</span>
                        <a href="{{ route('guru.quizzes.attempts.index', $quiz) }}" class="font-semibold text-slate-500 hover:text-slate-800">
                            {{ $quiz->attempts_count }} Peserta
                        </a>
                    </div>
                    <div class="flex items-center gap-3">
                        @unless($quiz->show_result)
                            <form action="{{ route('guru.quizzes.settings', $quiz) }}" method="POST" data-confirm="Terbitkan nilai kuis ini agar dapat dilihat siswa?">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="show_result" value="1">
                                <button type="submit" class="btn btn-primary !px-3 !py-1.5 !text-[11px]">
                                    Terbitkan nilai
                                </button>
                            </form>
                        @endunless
                        <a href="{{ route('guru.quizzes.recap', $quiz) }}" class="font-semibold text-brand-700 hover:text-brand-900">Rekap</a>
                        <a href="{{ route('guru.quizzes.show', $quiz) }}#pengaturan" class="btn btn-secondary !px-3 !py-1.5 !text-[11px]">
                            Pengaturan
                        </a>
                        <a href="{{ route('guru.quizzes.edit', $quiz) }}" class="font-semibold text-slate-500 hover:text-slate-800">Edit</a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($quizzes->hasPages())
        <div class="card p-4">
            {{ $quizzes->links() }}
        </div>
        @endif
    @endif
</div>
@endsection
