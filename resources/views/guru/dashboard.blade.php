@extends('layouts.app', ['title' => 'Dashboard Guru'])

@section('content')
<div class="space-y-6">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-[#17664e]">Dashboard guru</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#143e32] sm:text-[28px]">Selamat pagi, {{ Auth::user()->name }}</h1>
            <p class="mt-1.5 text-xs text-slate-500">Siap membantu siswa melangkah lebih jauh hari ini?</p>
        </div>
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end">
            <form action="{{ route('guru.dashboard') }}" method="GET" class="flex flex-wrap items-end gap-2">
                @include('partials.semester-filter', [
                    'label' => 'Periode data',
                    'wrapperClass' => 'w-52',
                    'emptyLabel' => 'Semua periode',
                ])
                <button type="submit" class="btn btn-secondary !rounded-lg !px-4 !py-2.5 !text-[11px]">Terapkan</button>
            </form>
            <a href="{{ route('guru.quizzes.create') }}" class="btn btn-primary !rounded-lg !px-4 !py-2.5 !text-[11px]">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Buat kuis baru
            </a>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Kuis aktif</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $stats['active_quizzes'] }}</p>
            <p class="stat-card-sub !text-[10px]">Kuis yang diterbitkan</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Kelas diajar</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $stats['taught_classes'] }}</p>
            <p class="stat-card-sub !text-[10px]">Kelas yang Anda ampu</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Perlu diperiksa</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-amber-600">{{ $stats['pending_gradings'] }}</p>
            <p class="stat-card-sub !text-[10px]">Jawaban esai menunggu</p>
        </div>
        <div
            x-data="{
                open: false,
                selectedClassId: null,
                hoveredClassId: null,
                classAverages: @js($classAverageOptions),
                overallLabel: @js($stats['average_score'] !== null ? number_format($stats['average_score'], 1, ',', '.') : '—'),
                periodLabel: @js($periodLabel),
                hasAnyScore: @js($classAverageOptions->contains('has_scores', true)),
                get activeClass() {
                    const activeId = this.hoveredClassId ?? this.selectedClassId;
                    if (activeId === null) {
                        return null;
                    }

                    return this.classAverages.find((option) => option.id === Number(activeId)) || null;
                },
                get activeName() {
                    return this.activeClass ? this.activeClass.name : 'Semua kelas';
                },
                get activeLabel() {
                    return this.activeClass ? this.activeClass.average_label : this.overallLabel;
                },
                get activeMeta() {
                    return this.activeClass
                        ? this.activeClass.quiz_count + ' kuis • ' + this.activeClass.student_count + ' siswa'
                        : this.classAverages.length + ' kelas diajar';
                },
                isActive(id) {
                    const activeId = this.hoveredClassId ?? this.selectedClassId;
                    return activeId !== null && Number(activeId) === Number(id);
                },
                selectClass(id) {
                    this.selectedClassId = Number(id);
                }
            }"
            @keydown.escape.window="open = false"
        >
            <button
                type="button"
                @click="open = true"
                aria-haspopup="dialog"
                :aria-expanded="open"
                class="stat-card group w-full cursor-pointer !rounded-xl !p-4 text-left transition hover:border-[#17664e] hover:shadow-md focus:outline-none focus:ring-2 focus:ring-[#17664e]/30"
            >
                <p class="stat-card-label !normal-case !tracking-normal">Rata-rata nilai</p>
                <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $stats['average_score'] !== null ? number_format($stats['average_score'], 1, ',', '.') : '—' }}</p>
                <p class="stat-card-sub !text-[10px]">Rata-rata seluruh kelas yang Anda ajar</p>
            </button>

            <div x-show="open" x-cloak x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">
                <div class="fixed inset-0 bg-slate-950/50 backdrop-blur-sm" @click="open = false"></div>
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="class-average-title"
                    class="donut-dialog relative w-full max-w-3xl rounded-2xl bg-white p-5 shadow-2xl ring-1 ring-slate-900/10 sm:p-6"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 id="class-average-title" class="text-lg font-extrabold text-slate-800">Rata-rata nilai per kelas</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Distribusi nilai rata-rata seluruh kelas yang Anda ajar • <span x-text="periodLabel">{{ $periodLabel }}</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="badge badge-green">Rata-rata {{ $stats['average_score'] !== null ? number_format($stats['average_score'], 1, ',', '.') : '—' }}</span>
                            <button type="button" @click="open = false" aria-label="Tutup pop-up" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    @if($classAverageOptions->isNotEmpty())
                        <div class="mt-6 flex flex-col items-center gap-6 sm:flex-row sm:items-start">
                            <div class="donut-chart">
                                <svg viewBox="0 0 200 200" role="img" aria-label="Grafik distribusi rata-rata nilai per kelas">
                                    <circle cx="100" cy="100" r="72" fill="none" stroke="#eef2f5" stroke-width="18"></circle>
                                    @foreach($classAverageOptions as $classAverage)
                                        @if((float) $classAverage['share'] > 0)
                                            <circle
                                                class="donut-segment"
                                                :class="isActive({{ $classAverage['id'] }}) ? 'is-active' : ''"
                                                cx="100"
                                                cy="100"
                                                r="72"
                                                fill="none"
                                                stroke="{{ $classAverage['color'] }}"
                                                stroke-width="18"
                                                stroke-linecap="round"
                                                stroke-dasharray="{{ $classAverage['slice_dash'] }} {{ $classAverage['slice_gap'] }}"
                                                stroke-dashoffset="{{ $classAverage['slice_offset'] }}"
                                                transform="rotate(-90 100 100)"
                                                role="button"
                                                tabindex="0"
                                                aria-label="Kelas {{ $classAverage['name'] }}, rata-rata {{ $classAverage['average_label'] }}"
                                                @mouseenter="hoveredClassId = {{ $classAverage['id'] }}"
                                                @mouseleave="hoveredClassId = null"
                                                @focus="hoveredClassId = {{ $classAverage['id'] }}"
                                                @blur="hoveredClassId = null"
                                                @click="selectClass({{ $classAverage['id'] }})"
                                                @keydown.enter.prevent="selectClass({{ $classAverage['id'] }})"
                                                @keydown.space.prevent="selectClass({{ $classAverage['id'] }})"
                                            ><title>Kelas {{ $classAverage['name'] }} • {{ $classAverage['average_label'] }} ({{ $classAverage['share_label'] }}%)</title></circle>
                                        @endif
                                    @endforeach
                                </svg>
                                <div class="donut-center">
                                    <span class="donut-center-label" x-text="activeName">Semua kelas</span>
                                    <span class="donut-center-value" x-text="activeLabel">{{ $stats['average_score'] !== null ? number_format($stats['average_score'], 1, ',', '.') : '—' }}</span>
                                    <span class="donut-center-meta" x-text="activeMeta">{{ $classAverageOptions->count() }} kelas diajar</span>
                                </div>
                                @if(! $classAverageOptions->contains('has_scores', true))
                                    <p class="donut-empty-note">Belum ada nilai</p>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="mb-2 block text-xs font-semibold text-slate-600">Kelas yang Anda ajar</p>
                                <div class="donut-legend" role="radiogroup" aria-label="Pilih kelas">
                                    @foreach($classAverageOptions as $classAverage)
                                        <button
                                            type="button"
                                            role="radio"
                                            @click="selectClass({{ $classAverage['id'] }})"
                                            @mouseenter="hoveredClassId = {{ $classAverage['id'] }}"
                                            @mouseleave="hoveredClassId = null"
                                            :aria-checked="isActive({{ $classAverage['id'] }})"
                                            :class="isActive({{ $classAverage['id'] }}) ? 'is-active' : ''"
                                            class="donut-legend-item"
                                            aria-label="Kelas {{ $classAverage['name'] }}, rata-rata {{ $classAverage['average_label'] }}"
                                        >
                                            <span class="donut-legend-dot donut-dot-{{ $loop->index % 8 }}"></span>
                                            <span class="donut-legend-name">{{ $classAverage['name'] }}</span>
                                            <span class="donut-legend-share">{{ $classAverage['share_label'] }}%</span>
                                            <span class="donut-legend-value">{{ $classAverage['average_label'] }}</span>
                                            <span class="donut-legend-meta">{{ $classAverage['quiz_count'] }} kuis • {{ $classAverage['student_count'] }} siswa</span>
                                        </button>
                                    @endforeach
                                </div>
                                <p class="mt-3 text-[11px] leading-relaxed text-slate-400">
                                    Siswa tanpa nilai dihitung 0. Kelas tanpa nilai tetap ditampilkan. Arahkan kursor atau klik segmen/legend untuk detail.
                                </p>
                            </div>
                        </div>
                    @else
                        <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Belum ada kelas yang Anda ajar pada periode ini.</p>
                    @endif
                </section>
            </div>
        </div>
    </section>

    @if($pendingGradingAttempts->isNotEmpty())
        <section class="rounded-xl border border-amber-200 bg-[#fffaf0] p-4 sm:p-5">
            <div class="flex items-start gap-3">
                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-amber-500"></span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-bold text-amber-900">{{ $stats['pending_gradings'] }} jawaban esai menunggu penilaian</h2>
                    <div class="mt-3 space-y-2">
                        @foreach($pendingGradingAttempts as $attempt)
                            <div class="flex flex-col gap-2 rounded-lg border border-amber-100 bg-white px-3 py-2.5 text-xs sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-800">{{ $attempt->student->name }}</span>
                                    <span class="mx-1.5 text-slate-300">•</span>
                                    <span class="text-slate-600">{{ $attempt->quiz->title }}</span>
                                    <span class="mx-1.5 text-slate-300">•</span>
                                    <span class="text-slate-400">{{ $attempt->submitted_at?->format('d/m/Y H:i') ?? '-' }}</span>
                                </div>
                                <a href="{{ route('guru.attempts.grade', $attempt) }}" class="btn btn-primary !px-3 !py-1.5 !text-[10px]">Periksa jawaban →</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    <section class="card overflow-hidden !rounded-xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="section-title !text-[15px]">Kuis yang Anda kelola</h2>
                <p class="mt-1 text-[10px] text-slate-400">Kelola paket soal, pantau pengerjaan, dan lihat rekap nilai.</p>
            </div>
            <a href="{{ route('guru.quizzes.index') }}" class="text-[10px] font-semibold text-[#17664e] hover:text-[#104a39]">Lihat semua →</a>
        </div>

        @if($quizzes->isEmpty())
            <div class="empty-state">
                <p>Anda belum membuat kuis. Gunakan tombol <span class="font-semibold text-[#17664e]">Buat kuis baru</span> di atas untuk memulai.</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($quizzes->take(5) as $quiz)
                    <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div class="min-w-0">
                            <a href="{{ route('guru.quizzes.show', $quiz) }}" class="text-sm font-bold text-[#143e32] hover:text-[#17664e]">{{ $quiz->title }}</a>
                            <p class="mt-1 text-[10px] text-slate-500">
                                {{ $quiz->schoolClass->name }} • {{ $quiz->questions_count }} soal • {{ $quiz->duration_minutes }} menit
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[10px]">
                            @if($quiz->status === 'published')
                                <span class="badge badge-green">Berlangsung</span>
                            @elseif($quiz->status === 'closed')
                                <span class="badge badge-red">Ditutup</span>
                            @else
                                <span class="badge badge-slate">Draf</span>
                            @endif
                            <span class="text-slate-400">{{ $quiz->attempts_count }} peserta</span>
                            <a href="{{ route('guru.quizzes.recap', $quiz) }}" class="font-semibold text-[#17664e] hover:text-[#104a39]">Rekap nilai →</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
