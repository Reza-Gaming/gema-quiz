@extends('layouts.app', ['title' => 'Dashboard Siswa'])

@section('content')
@php
    $gradedAttempts = $myAttempts->filter(fn ($attempt) => $attempt->final_score !== null);
    $averageScore = $gradedAttempts->isNotEmpty() ? $gradedAttempts->avg('final_score') : null;
    $completedAttempts = $myAttempts->filter(fn ($attempt) => $attempt->isSubmitted())->count();
@endphp

<div class="space-y-6">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-[#17664e]">Dashboard siswa</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#143e32] sm:text-[28px]">Halo, {{ $student->name }}!</h1>
            <p class="mt-1.5 text-xs text-slate-500">
                Siap mengasah kemampuan?
                @if($student->classes->isNotEmpty())
                    <span class="mx-1 text-slate-300">•</span>
                    {{ $student->classes->pluck('name')->join(', ') }}
                @endif
                <span class="mx-1 text-slate-300">•</span>{{ now()->translatedFormat('l, d F Y') }}
            </p>
        </div>
        <span class="text-[10px] font-semibold text-slate-400">NIS {{ $student->username }}</span>
    </section>

    <form action="{{ route('siswa.dashboard') }}" method="GET" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:justify-between">
        @include('partials.semester-filter', [
            'label' => 'Periode data',
            'wrapperClass' => 'w-full sm:w-64',
            'emptyLabel' => 'Semua periode',
        ])
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            @if(request()->has('semester_id'))
                <a href="{{ route('siswa.dashboard') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <section class="hero-banner !rounded-2xl !border-0 !px-6 !py-6 sm:!px-8">
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex rounded-md bg-lime-200/20 px-2.5 py-1 text-[9px] font-bold uppercase tracking-wide text-lime-200">Semangat belajar</span>
                <h2 class="mt-3 text-xl font-bold tracking-tight sm:text-2xl">Sedikit latihan, banyak kemajuan.</h2>
                <p class="mt-2 max-w-xl text-xs leading-5 text-emerald-50/75">
                    @if($availableQuizzes->isNotEmpty())
                        Ada {{ $availableQuizzes->count() }} kuis yang menantimu. Yuk, lanjutkan perjalanan belajarmu.
                    @else
                        Terus jaga semangat belajarmu dan cek kembali saat ada kuis baru.
                    @endif
                </p>
            </div>
            <a href="#kuis-tersedia" class="btn shrink-0 !rounded-lg !bg-lime-200 !px-4 !py-2.5 !text-[11px] !font-bold !text-[#174c3c] hover:!bg-lime-100">
                Lihat kuis <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Kuis tersedia</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $availableQuizzes->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Siap dikerjakan</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Kuis selesai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $completedAttempts }}</p>
            <p class="stat-card-sub !text-[10px]">Dari seluruh pengerjaan</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Rata-rata nilai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $averageScore !== null ? number_format($averageScore, 1, ',', '.') : '—' }}</p>
            <p class="stat-card-sub !text-[10px]">Dari nilai yang sudah keluar</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Kuis mendatang</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $upcomingQuizzes->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Tersedia sesuai jadwal</p>
        </div>
    </section>

    <section id="kuis-tersedia" class="space-y-3 scroll-mt-24">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="section-title !text-[15px]">Kuis untukmu</h2>
                <p class="mt-1 text-[10px] text-slate-400">Pilih kuis yang sedang tersedia untuk kelasmu.</p>
            </div>
            <span class="badge badge-green">{{ $availableQuizzes->count() }} tersedia</span>
        </div>

        @if($availableQuizzes->isEmpty())
            <div class="card empty-state !rounded-xl">
                <svg class="h-8 w-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a2 2 0 01.707.293l5.414 5.414a2 2 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <p>Tidak ada kuis yang sedang aktif untuk kelas Anda.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach($availableQuizzes as $quiz)
                    @php
                        $myAttempt = $myAttempts->firstWhere('quiz_id', $quiz->id);
                    @endphp
                    <article class="card flex flex-col justify-between !rounded-xl !p-4 transition hover:-translate-y-0.5 hover:shadow-md">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-[#edf4eb] px-2 py-1 text-[9px] font-semibold text-[#17664e]">{{ $quiz->subject->name }}</span>
                                <span class="text-[10px] text-slate-400">{{ $quiz->questions_count }} soal</span>
                            </div>
                            <h3 class="mt-3 text-sm font-bold leading-snug text-[#143e32]">{{ $quiz->title }}</h3>
                            <p class="mt-1.5 text-[10px] text-slate-500">Bu/Pak {{ $quiz->teacher->name }} • {{ $quiz->duration_minutes }} menit</p>
                            <p class="mt-3 text-[10px] text-slate-400">Batas pengerjaan {{ $quiz->end_time->translatedFormat('d M, H:i') }}</p>
                        </div>
                        <div class="mt-4">
                            @if($myAttempt && $myAttempt->isSubmitted())
                                <a href="{{ route('siswa.attempts.result', $myAttempt) }}" class="btn btn-secondary w-full !rounded-lg !text-[10px]">
                                    {{ $quiz->show_result ? 'Lihat hasil' : 'Lihat status' }} →
                                </a>
                            @elseif($myAttempt)
                                <a href="{{ route('siswa.attempts.take', $myAttempt) }}" class="btn btn-primary w-full !rounded-lg !text-[10px]">Lanjutkan kuis →</a>
                            @else
                                <a href="{{ route('siswa.quizzes.show', $quiz) }}" class="btn btn-primary w-full !rounded-lg !text-[10px]">Mulai kuis →</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section id="kuis-mendatang" class="space-y-3 scroll-mt-24">
        <div class="flex items-center justify-between">
            <h2 class="section-title !text-[15px]">Jadwal kuis</h2>
            <span class="text-[10px] text-slate-400">{{ $upcomingQuizzes->count() }} kuis mendatang</span>
        </div>
        @if($upcomingQuizzes->isNotEmpty())
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($upcomingQuizzes as $quiz)
                    <article class="card !rounded-xl !p-4">
                        <span class="rounded-md bg-[#edf4eb] px-2 py-1 text-[9px] font-semibold text-[#17664e]">{{ $quiz->subject->name }}</span>
                        <h3 class="mt-3 text-sm font-bold text-[#143e32]">{{ $quiz->title }}</h3>
                        <p class="mt-2 text-[10px] text-slate-500">Mulai {{ $quiz->start_time->translatedFormat('d M Y, H:i') }}</p>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-dashed border-slate-200 bg-white px-4 py-5 text-center text-[10px] text-slate-400">
                Belum ada kuis yang dijadwalkan untuk kelas Anda.
            </div>
        @endif
    </section>

    <section id="riwayat" class="card scroll-mt-24 !rounded-xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="section-title !text-[15px]">Hasil & nilai</h2>
                <p class="mt-1 text-[10px] text-slate-400">Riwayat pengerjaan kuis dan nilai yang telah diterbitkan.</p>
            </div>
            <span class="text-[10px] text-slate-400">{{ $myAttempts->count() }} pengerjaan</span>
        </div>

        @if($myAttempts->isEmpty())
            <div class="empty-state"><p>Anda belum pernah mengerjakan kuis.</p></div>
        @else
            <div class="table-scroll" role="region" aria-label="Riwayat hasil dan nilai, geser untuk melihat kolom lainnya" tabindex="0">
                <table class="data-table min-w-[650px]">
                    <thead>
                        <tr><th>Kuis</th><th>Mapel</th><th>Waktu</th><th>Status</th><th class="text-right">Nilai</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($myAttempts as $attempt)
                            <tr class="@include('partials.remedial-row-class', ['attempt' => $attempt])">
                                <td class="max-w-xs font-semibold text-slate-800">
                                    {{ $attempt->quiz->title }}
                                    @if($attempt->isRemedial())
                                        <span class="mt-1 inline-block">
                                            @include('partials.remedial-attempt-badge', ['attempt' => $attempt])
                                        </span>
                                    @endif
                                </td>
                                <td><span class="badge badge-green font-mono">{{ $attempt->quiz->subject->code }}</span></td>
                                <td class="text-xs text-slate-500">{{ $attempt->started_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($attempt->status === 'grading_pending')
                                        <span class="badge badge-amber">Menunggu penilaian</span>
                                    @elseif($attempt->status === 'completed')
                                        <span class="badge badge-green">Selesai dinilai</span>
                                    @else
                                        <span class="badge badge-blue">Sedang dikerjakan</span>
                                    @endif
                                </td>
                                <td class="text-right font-extrabold">
                                    @if(! $attempt->quiz->show_result)
                                        <span class="text-xs font-semibold italic text-slate-400">Disembunyikan</span>
                                    @elseif($attempt->final_score !== null)
                                        <span class="text-base text-[#17664e]">{{ $attempt->final_score }}</span>
                                    @elseif($attempt->status === 'grading_pending')
                                        <span class="text-xs italic text-amber-600">Dalam proses</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($attempt->isSubmitted())
                                        <a href="{{ route('siswa.attempts.result', $attempt) }}" class="text-xs font-bold text-[#17664e] hover:text-[#104a39]">Lihat hasil →</a>
                                    @else
                                        <a href="{{ route('siswa.attempts.take', $attempt) }}" class="text-xs font-bold text-[#17664e] hover:text-[#104a39]">Lanjutkan →</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
