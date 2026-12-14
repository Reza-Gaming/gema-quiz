@extends('layouts.app', ['title' => 'Jadwal Kuis'])

@section('content')
@php
    $groups = [
        ['key' => 'today', 'title' => 'Hari ini', 'desc' => 'Kuis yang dijadwalkan hari ini.', 'items' => $todayQuizzes, 'empty' => 'Tidak ada kuis hari ini.'],
        ['key' => 'week', 'title' => 'Minggu ini', 'desc' => 'Kuis dalam minggu berjalan.', 'items' => $thisWeekQuizzes, 'empty' => 'Tidak ada kuis lain minggu ini.'],
        ['key' => 'future', 'title' => 'Mendatang', 'desc' => 'Kuis setelah minggu ini.', 'items' => $futureQuizzes, 'empty' => 'Belum ada kuis yang dijadwalkan.'],
        ['key' => 'finished', 'title' => 'Selesai', 'desc' => 'Kuis yang waktunya telah berakhir.', 'items' => $finishedQuizzes, 'empty' => 'Belum ada kuis yang selesai.'],
    ];
@endphp

<div class="space-y-5">

    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang siswa</p>
            <h1 class="page-header-title">Jadwal Kuis</h1>
            <p class="page-header-desc">Pantau jadwal pelaksanaan kuis untuk kelas Anda dan siapkan diri lebih awal.</p>
        </div>
        <a href="{{ route('siswa.quizzes.index') }}" class="btn btn-secondary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke kuis saya
        </a>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Hari ini</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $todayQuizzes->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Kuis dijadwalkan</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Minggu ini</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $thisWeekQuizzes->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Setelah hari ini</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Mendatang</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $futureQuizzes->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Setelah minggu ini</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Selesai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-slate-600">{{ $finishedQuizzes->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Waktu telah berakhir</p>
        </div>
    </div>

    <form action="{{ route('siswa.schedule.index') }}" method="GET" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="grid w-full gap-3 sm:max-w-xl sm:grid-cols-2">
            @include('partials.semester-filter', [
                'wrapperClass' => 'w-full',
                'emptyLabel' => 'Semua periode',
            ])
            <div>
                <label for="subject" class="form-label">Mata pelajaran</label>
                <select id="subject" name="subject" class="form-select">
                    <option value="">Semua mapel</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((string) $subjectId === (string) $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            @if($subjectId || request()->has('semester_id'))
                <a href="{{ route('siswa.schedule.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    @foreach($groups as $group)
        <section class="space-y-3">
            <div class="flex items-end justify-between">
                <div>
                    <h2 class="section-title !text-[15px]">{{ $group['title'] }}</h2>
                    <p class="mt-1 text-[10px] text-slate-400">{{ $group['desc'] }}</p>
                </div>
                <span class="badge badge-slate">{{ $group['items']->count() }} kuis</span>
            </div>

            @if($group['items']->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-200 bg-white px-4 py-5 text-center text-[10px] text-slate-400">
                    {{ $group['empty'] }}
                </div>
            @else
                <div class="space-y-3">
                    @foreach($group['items']->sortBy('start_time') as $quiz)
                        @php
                            $attempt = $myAttempts->get($quiz->id);
                            $isLive = now()->betweenIncluded($quiz->start_time, $quiz->end_time);
                            $isPast = $quiz->end_time->isPast();
                        @endphp
                        <article class="card flex flex-col gap-4 !rounded-xl p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-start gap-4">
                                <div class="flex h-16 w-16 flex-shrink-0 flex-col items-center justify-center rounded-xl bg-[#edf4eb] text-[#17664e]">
                                    <span class="text-[10px] font-bold uppercase tracking-wide">{{ $quiz->start_time->translatedFormat('M') }}</span>
                                    <span class="text-xl font-extrabold leading-none">{{ $quiz->start_time->translatedFormat('d') }}</span>
                                    <span class="mt-0.5 text-[9px] font-semibold">{{ $quiz->start_time->format('H:i') }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="badge badge-green font-mono">{{ $quiz->subject->code }}</span>
                                        <span class="badge badge-slate">{{ $quiz->schoolClass->name }}</span>
                                        @if($isLive)
                                            <span class="badge badge-green">Berlangsung</span>
                                        @elseif($isPast)
                                            <span class="badge badge-slate">Selesai</span>
                                        @else
                                            <span class="badge badge-blue">Mendatang</span>
                                        @endif
                                    </div>
                                    <h3 class="mt-2 text-sm font-bold text-[#143e32]">{{ $quiz->title }}</h3>
                                    <p class="mt-1 text-[10px] text-slate-500">
                                        {{ $quiz->teacher->name }} &bull; {{ $quiz->duration_minutes }} menit &bull; {{ $quiz->questions_count }} soal
                                    </p>
                                    <p class="mt-1 text-[11px] text-slate-500">
                                        {{ $quiz->start_time->translatedFormat('d M Y, H:i') }} &ndash; {{ $quiz->end_time->translatedFormat('d M Y, H:i') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-shrink-0 items-center gap-2 sm:flex-col sm:items-end">
                                @if($attempt && $attempt->isSubmitted())
                                    <a href="{{ route('siswa.attempts.result', $attempt) }}" class="btn btn-secondary !rounded-lg !px-3 !py-2 !text-[11px]">Lihat hasil →</a>
                                @elseif($attempt && $attempt->isInProgress())
                                    <a href="{{ route('siswa.attempts.take', $attempt) }}" class="btn btn-primary !rounded-lg !px-3 !py-2 !text-[11px]">Lanjutkan →</a>
                                @elseif($isLive)
                                    <a href="{{ route('siswa.quizzes.show', $quiz) }}" class="btn btn-primary !rounded-lg !px-3 !py-2 !text-[11px]">Masuk kuis →</a>
                                @elseif($isPast)
                                    <span class="rounded-lg bg-slate-100 px-3 py-2 text-[11px] font-semibold text-slate-400">Tidak dikerjakan</span>
                                @else
                                    <span class="rounded-lg bg-slate-100 px-3 py-2 text-[11px] font-semibold text-slate-400">Belum dibuka</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach
</div>
@endsection
