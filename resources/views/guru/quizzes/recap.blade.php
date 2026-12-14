@extends('layouts.app', ['title' => 'Statistik Nilai - ' . $quiz->title])

@section('content')
@php
    $maxCount = max($scoreDistribution ?: [1]);
    if ($maxCount <= 0) $maxCount = 1;
    $completedCount = $attempts->where('status', 'completed')
        ->filter(fn ($attempt) => $attempt->final_score !== null)
        ->count();
@endphp

<div class="space-y-6">
    <!-- Header Section -->
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#17664e]">Ruang guru</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#143e32] sm:text-[28px]">Statistik nilai</h1>
            <p class="mt-1.5 text-xs text-slate-500">Dari angka menjadi langkah belajar yang lebih baik.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="hidden text-xs font-medium text-slate-400 sm:inline">{{ now()->translatedFormat('d M Y') }}</span>
            <a href="{{ route('guru.quizzes.recap.analysis', $quiz) }}" class="btn btn-secondary !rounded-xl !px-4 !py-2.5 !text-xs shadow-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h17"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m7 15 4-4 3 2 5-6"/></svg>
                Analisis butir soal
            </a>
            <a href="{{ $includeUnattempted ? route('guru.quizzes.recap.export', $quiz) : route('guru.quizzes.recap.export', ['quiz' => $quiz, 'unattempted' => 'exclude']) }}" class="btn btn-secondary !rounded-xl !px-4 !py-2.5 !text-xs shadow-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0 4-4m-4 4-4-4M4 20h16"/></svg>
                Ekspor CSV
            </a>
            <a href="{{ $includeUnattempted ? route('guru.quizzes.recap.print', $quiz) : route('guru.quizzes.recap.print', ['quiz' => $quiz, 'unattempted' => 'exclude']) }}" target="_blank" rel="noopener" title="Cetak atau simpan laporan sebagai PDF" class="btn btn-primary !rounded-xl !px-4 !py-2.5 !text-xs shadow-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Ekspor laporan PDF
            </a>
        </div>
    </section>

    <!-- Quiz picker -->
    <div class="card !rounded-2xl border border-slate-100 bg-white p-2.5 shadow-sm"
         x-data="quizPicker(@js($quizOptions), {{ (int) $quiz->id }}, @js($defaultPeriodKey))"
         x-init="periodFilter = @js($defaultPeriodKey)"
         @keydown.escape.window="closePicker">
        <form method="GET" action="{{ route('guru.statistics.index') }}" class="flex flex-wrap items-center gap-2 sm:gap-3">
            <input type="hidden" name="quiz_id" :value="selectedQuizId">
            <input type="hidden" name="unattempted" value="{{ $includeUnattempted ? 'include' : 'exclude' }}">
            <button type="button"
                    @click="showPicker"
                    aria-haspopup="dialog"
                    :aria-expanded="open"
                    class="flex min-w-[240px] flex-1 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left text-xs font-semibold text-slate-800 transition hover:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/20">
                <span class="truncate" x-text="selectedQuizLabel"></span>
                <svg class="h-4 w-4 shrink-0 text-slate-400 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div class="flex items-center gap-2 text-xs">
                <span class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 font-bold text-[#17664e]">
                    {{ $quiz->schoolClass->name }}
                </span>
                <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 font-medium text-slate-600">
                    {{ $quiz->subject->name }}
                </span>
                <span class="inline-flex items-center rounded-lg bg-slate-50 px-3 py-1.5 font-medium text-slate-500">
                    {{ $periodLabel }}
                </span>
                <span class="hidden rounded-lg bg-slate-50 px-3 py-1.5 text-slate-500 md:inline-flex">
                    Target KKM: <strong class="ml-1 text-slate-700">{{ $kkm }}</strong>
                </span>

                <div class="ml-auto flex items-center gap-1.5 text-[10px] font-semibold">
                    <span class="hidden text-slate-400 sm:inline">Sudah ujian saja</span>
                    <a href="{{ route('guru.statistics.index', ['quiz_id' => $quiz->id, 'unattempted' => $includeUnattempted ? 'exclude' : 'include']) }}"
                       role="switch"
                       aria-checked="{{ ! $includeUnattempted ? 'true' : 'false' }}"
                       aria-label="Hanya siswa yang sudah mengerjakan kuis"
                       title="{{ $includeUnattempted ? 'Aktifkan: hanya siswa yang sudah mengerjakan yang dihitung' : 'Nonaktifkan: semua siswa kelas dihitung, nilai kosong tetap 0' }}"
                       class="mini-switch"></a>
                </div>
            </div>

            <div x-show="open" x-cloak x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">
                <div class="fixed inset-0 bg-slate-950/50 backdrop-blur-sm" @click="closePicker"></div>
                <section role="dialog"
                         aria-modal="true"
                         aria-labelledby="quiz-picker-title"
                         class="relative flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                        <div>
                            <h2 id="quiz-picker-title" class="text-lg font-extrabold text-slate-800">Pilih ujian</h2>
                            <p class="mt-1 text-xs text-slate-500">Saring ujian berdasarkan tahun ajaran, kelas, dan mata pelajaran, lalu urutkan menurut waktu pelaksanaan.</p>
                        </div>
                        <button type="button" @click="closePicker" aria-label="Tutup pop-up" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </header>

                    <div class="grid gap-3 border-b border-slate-100 px-5 py-4 sm:grid-cols-2 sm:px-6">
                        <label class="relative block sm:col-span-2">
                            <span class="sr-only">Cari ujian</span>
                            <svg class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m20 20-4-4"/></svg>
                            <input type="search" x-model="search" placeholder="Cari nama ujian, kelas, atau mata pelajaran"
                                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/15">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">Filter tahun ajaran &amp; semester</span>
                            <span class="relative mt-1 block">
                                <select x-model="periodFilter" class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-3 pr-9 text-xs font-semibold text-slate-700 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/15">
                                    <option value="">Semua periode</option>
                                    @foreach($periodOptions as $periodOption)
                                        <option value="{{ $periodOption['key'] }}" @selected($periodOption['key'] === $defaultPeriodKey)>{{ $periodOption['label'] }}</option>
                                    @endforeach
                                </select>
                                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m7 10 5 5 5-5"/></svg>
                            </span>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">Filter kelas</span>
                            <span class="relative mt-1 block">
                                <select x-model="classFilter" class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-3 pr-9 text-xs font-semibold text-slate-700 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/15">
                                    <option value="">Semua kelas</option>
                                    @foreach($classOptions as $classOption)
                                        <option value="{{ $classOption['id'] }}">{{ $classOption['name'] }}</option>
                                    @endforeach
                                </select>
                                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m7 10 5 5 5-5"/></svg>
                            </span>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">Filter mata pelajaran</span>
                            <span class="relative mt-1 block">
                                <select x-model="subjectFilter" class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-3 pr-9 text-xs font-semibold text-slate-700 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/15">
                                    <option value="">Semua mata pelajaran</option>
                                    @foreach($subjectOptions as $subjectOption)
                                        <option value="{{ $subjectOption['id'] }}">{{ $subjectOption['name'] }}</option>
                                    @endforeach
                                </select>
                                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m7 10 5 5 5-5"/></svg>
                            </span>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">Urutkan waktu ujian</span>
                            <span class="relative mt-1 block">
                                <select x-model="sortBy" class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-3 pr-9 text-xs font-semibold text-slate-700 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/15">
                                    <option value="time_desc">Waktu ujian terbaru</option>
                                    <option value="time_asc">Waktu ujian terlama</option>
                                </select>
                                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m7 10 5 5 5-5"/></svg>
                            </span>
                        </label>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto px-5 py-3 sm:px-6">
                        <p class="mb-2 text-[11px] font-semibold text-slate-400"><span x-text="visibleQuizCount"></span> ujian ditemukan</p>
                        <div class="space-y-2">
                            <template x-for="option in visibleQuizzes" :key="option.id">
                                <label class="group flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition focus-within:ring-2 focus-within:ring-[#17664e]/20"
                                       :class="selectedQuizId === option.id ? 'border-[#17664e] bg-emerald-50/60 ring-1 ring-[#17664e]/20' : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'">
                                    <input type="radio" x-model.number="selectedQuizId" :value="option.id" class="peer sr-only">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 bg-white transition"
                                          :class="selectedQuizId === option.id ? 'border-[#17664e]' : 'border-slate-300 group-hover:border-slate-400'"
                                          aria-hidden="true">
                                        <span class="h-2.5 w-2.5 rounded-full bg-[#17664e] transition"
                                              :class="selectedQuizId === option.id ? 'scale-100 opacity-100' : 'scale-0 opacity-0'"></span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-bold text-slate-800" x-text="option.title"></span>
                                        <span class="mt-1 flex flex-wrap gap-x-2 gap-y-1 text-[11px] text-slate-500">
                                            <span x-text="option.class_name"></span>
                                            <span aria-hidden="true">•</span>
                                            <span x-text="option.subject_name"></span>
                                        </span>
                                        <span class="mt-1 block text-[10px] font-medium text-slate-400" x-text="option.semester_label"></span>
                                        <span class="mt-1.5 block text-[10px] font-medium text-slate-400" x-text="option.scheduled_label"></span>
                                    </span>
                                </label>
                            </template>
                        </div>
                        <div x-show="noVisibleQuizzes" class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center text-sm text-slate-500">
                            Tidak ada ujian yang cocok dengan pencarian.
                        </div>
                    </div>

                    <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" @click="closePicker" class="btn btn-secondary">Batal</button>
                        <button type="submit" :disabled="statsDisabled" class="btn btn-primary disabled:cursor-not-allowed disabled:opacity-50">Tampilkan statistik</button>
                    </footer>
                </section>
            </div>
        </form>
    </div>

    <!-- 4 Key Metric Cards (Sesuai Desain PDF) -->
    <section class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        <!-- Rata-rata kelas -->
        <div class="stat-card !rounded-2xl !p-5">
            <p class="stat-card-label !text-xs !font-semibold !text-slate-500">Rata-rata kelas</p>
            <p class="stat-card-value !mt-2.5 !text-3xl !font-black !tracking-tight !text-[#174c3c]">
                {{ $averageFinal !== null ? number_format($averageFinal, 1, ',', '.') : '—' }}
            </p>
            <p class="stat-card-sub !mt-2 flex items-center gap-1.5 !text-[11px] !font-medium">
                @if($diffFromPrev !== null)
                    <span class="{{ $diffFromPrev >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-bold">
                        {{ $diffFromPrev >= 0 ? '↑ +' . $diffFromPrev : '↓ ' . $diffFromPrev }} poin
                    </span>
                    <span class="text-slate-400">dari kuis sebelumnya • {{ $includeUnattempted ? $classStudentCount . ' siswa kelas, nilai kosong dihitung 0' : $statStudentCount . ' siswa sudah ujian' }}</span>
                @else
                    <span class="text-slate-400">{{ $includeUnattempted ? $classStudentCount . ' siswa kelas • nilai belum ada dihitung 0' : $statStudentCount . ' siswa sudah ujian • ' . $unscoredCount . ' belum dihitung' }}</span>
                @endif
            </p>
        </div>

        <!-- Nilai tertinggi -->
        <div class="stat-card !rounded-2xl !p-5">
            <p class="stat-card-label !text-xs !font-semibold !text-slate-500">Nilai tertinggi</p>
            <p class="stat-card-value !mt-2.5 !text-3xl !font-black !tracking-tight !text-[#174c3c]">
                {{ $maxFinal !== null ? number_format($maxFinal, 0, ',', '.') : '—' }}
            </p>
            <p class="stat-card-sub !mt-2 !text-[11px] !font-medium text-slate-400">Capaian terbaik di kelas</p>
        </div>

        <!-- Nilai terendah -->
        <div class="stat-card !rounded-2xl !p-5">
            <p class="stat-card-label !text-xs !font-semibold !text-slate-500">Nilai terendah</p>
            <p class="stat-card-value !mt-2.5 !text-3xl !font-black !tracking-tight !text-[#174c3c]">
                {{ $minFinal !== null ? number_format($minFinal, 0, ',', '.') : '—' }}
            </p>
            <p class="stat-card-sub !mt-2 !text-[11px] !font-medium {{ $needsFollowUpCount > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                {{ $needsFollowUpCount > 0 ? $needsFollowUpCount . ' perlu pendampingan' : 'Tidak ada nilai selesai di bawah KKM' }}
            </p>
        </div>

        <!-- Ketuntasan -->
        <div class="stat-card !rounded-2xl !p-5">
            <p class="stat-card-label !text-xs !font-semibold !text-slate-500">Ketuntasan</p>
            <p class="stat-card-value !mt-2.5 !text-3xl !font-black !tracking-tight !text-[#174c3c]">
                {{ $passRate !== null ? number_format($passRate, 1, ',', '.') . '%' : '—' }}
            </p>
            <p class="stat-card-sub !mt-2 !text-[11px] !font-medium text-slate-400">
                @if($statStudentCount > 0)
                    <span class="font-bold text-slate-700">{{ $passedCount }}</span> dari {{ $statStudentCount }} {{ $includeUnattempted ? 'siswa kelas' : 'siswa yang sudah ujian' }} • KKM {{ $kkm }}
                @else
                    {{ $includeUnattempted ? 'Belum ada siswa di kelas' : 'Belum ada siswa yang sudah ujian' }} • KKM {{ $kkm }}
                @endif
            </p>
        </div>
    </section>

    <!-- Visual Charts Row: Sebaran Nilai + Kemajuan Kelas -->
    <section class="grid gap-5 lg:grid-cols-2">
        <!-- Sebaran Nilai (Histogram Bar Chart) -->
        <div class="card !rounded-2xl p-5 sm:p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Sebaran nilai</h2>
                    <p class="mt-0.5 text-[11px] text-slate-400">Jumlah siswa per rentang nilai • {{ $includeUnattempted ? $classStudentCount . ' siswa kelas (tanpa nilai dihitung 0)' : $statStudentCount . ' siswa sudah ujian' }}</p>
                </div>
                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-[#17664e]">Distribusi</span>
            </div>

            <!-- Histogram Vertikal Modern persis mockup -->
            <div class="mt-6 flex h-48 items-end justify-between gap-3 border-b border-slate-100 pb-2 sm:gap-6">
                @php
                    $ranges = [
                        ['key' => '0–59', 'label' => '0–59', 'color' => 'rgb(247, 251, 36)'],
                        ['key' => '60–74', 'label' => '60–74', 'color' => 'rgb(194, 245, 11)'],
                        ['key' => '75–84', 'label' => '75–84', 'color' => '#10b981'],
                        ['key' => '85–100', 'label' => '85–100', 'color' => '#17664e'],
                    ];
                @endphp

                @foreach($ranges as $r)
                    @php
                        $count = $scoreDistribution[$r['key']] ?? 0;
                        $barHeight = $count > 0 ? max(14, ($count / $maxCount) * 120) : 4;
                    @endphp
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <span class="text-xs font-bold text-slate-700 transition group-hover:scale-110">{{ $count }}</span>
                        <svg class="h-[120px] w-full max-w-[56px] flex-none overflow-visible transition-all duration-300 group-hover:opacity-90" viewBox="0 0 56 120" aria-hidden="true">
                            <rect x="0" y="{{ 120 - $barHeight }}" width="56" height="{{ $barHeight }}" rx="8" fill="{{ $count > 0 ? $r['color'] : '#e2e8f0' }}" />
                        </svg>
                    </div>
                @endforeach
            </div>

            <!-- Label Sumbu X -->
            <div class="mt-2.5 flex items-center justify-between gap-3 text-center text-[11px] font-semibold text-slate-500 sm:gap-6">
                @foreach($ranges as $r)
                    <div class="flex-1">{{ $r['label'] }}</div>
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-400">
                <span class="flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-amber-400"></span> Di bawah KKM (&lt; {{ $kkm }})
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-[#17664e]"></span> Tuntas (≥ {{ $kkm }})
                </span>
            </div>
        </div>

        <!-- Kemajuan Kelas (Trend Line dari 5 kuis terakhir) -->
        <div class="card !rounded-2xl p-5 sm:p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Kemajuan kelas</h2>
                    <p class="mt-0.5 text-[11px] text-slate-400">Rata-rata nilai kuis di kelas {{ $quiz->schoolClass->name }}</p>
                </div>
                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-[#17664e]">Tren</span>
            </div>

            @if(count($trendData) > 0)
                @php
                    $n = count($trendData);
                    $trendSegments = [];
                    $trendPoints = [];
                    $previousPoint = null;
                    $kkmLineY = 174 - ($kkm * 1.5);

                    foreach ($trendData as $idx => $t) {
                        $x = $n > 1 ? 48 + ($idx / ($n - 1)) * 592 : 334;

                        if ($t['avg'] === null) {
                            $previousPoint = null;
                            continue;
                        }

                        $score = max(0, min(100, (float) $t['avg']));
                        $y = 174 - ($score * 1.5);
                        $point = "$x,$y";

                        if ($previousPoint !== null) {
                            $trendSegments[] = "$previousPoint $point";
                        }

                        $scoreLabel = $score == round($score)
                            ? (string) (int) $score
                            : number_format($score, 1, ',', '.');
                        $trendPoints[] = [
                            'x' => $x,
                            'y' => $y,
                            'title' => $t['title'],
                            'score' => $score,
                            'label' => $scoreLabel,
                            'is_current' => $t['is_current'],
                        ];
                        $previousPoint = $point;
                    }
                @endphp
                <div class="mt-6 h-40 w-full">
                    <svg class="h-full w-full" viewBox="0 0 660 205" role="img" aria-label="Grafik rata-rata nilai per kuis">
                        @foreach([24, 61.5, 99, 136.5, 174] as $index => $y)
                            <line x1="48" y1="{{ $y }}" x2="640" y2="{{ $y }}"
                                  stroke="{{ $index === 1 ? '#86b8a7' : '#e2e8f0' }}"
                                  stroke-width="1"
                                  @if($index === 1 && $kkm === 75) stroke-dasharray="5 5" @endif />
                            <text x="0" y="{{ $y + 4 }}" fill="#94a3b8" font-size="10">{{ 100 - ($index * 25) }}</text>
                        @endforeach
                        @if($kkm !== 75)
                            <line x1="48" y1="{{ round($kkmLineY, 1) }}" x2="640" y2="{{ round($kkmLineY, 1) }}"
                                  stroke="#86b8a7" stroke-width="1" stroke-dasharray="5 5" />
                        @endif
                        <polyline points="{{ implode(' ', $trendSegments) }}" fill="none" stroke="#17664e"
                                  stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        @foreach($trendPoints as $point)
                            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="16"
                                    fill="{{ $point['is_current'] ? '#17664e' : '#ffffff' }}"
                                    stroke="#17664e" stroke-width="2">
                                <title>{{ $point['title'] }}: {{ number_format($point['score'], 1, ',', '.') }}</title>
                            </circle>
                            <text x="{{ $point['x'] }}" y="{{ $point['y'] }}" text-anchor="middle" dominant-baseline="central"
                                  font-size="10" font-weight="700"
                              fill="{{ $point['is_current'] ? '#ffffff' : '#17664e' }}">
                                {{ $point['label'] }}
                            </text>
                        @endforeach
                        <text x="580" y="{{ round($kkmLineY - 6, 1) }}" fill="#17664e" font-size="10" font-weight="600">KKM {{ $kkm }}</text>
                    </svg>
                </div>

                <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-[11px] font-semibold text-slate-500">
                    @foreach($trendData as $idx => $t)
                        <div class="max-w-[70px] truncate text-center {{ $t['is_current'] ? 'font-bold text-[#17664e]' : '' }}"
                             title="{{ $t['avg'] === null ? 'Belum ada nilai selesai' : $t['title'] }}">
                            Kuis {{ $idx + 1 }}
                        </div>
                    @endforeach
                </div>
            @else
                <div class="flex h-48 items-center justify-center text-xs text-slate-400">
                    Belum ada kuis sebelumnya untuk kelas ini.
                </div>
            @endif

            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-400">
                <span>Garis putus-putus: Standar KKM ({{ $kkm }})</span>
                <span class="font-semibold text-emerald-700">Kuis Terpilih: {{ $quiz->title }}</span>
            </div>
        </div>
    </section>

    <!-- Banner Peringatan Siswa Butuh Pendampingan (Sesuai PDF Mockup) -->
    @if($needsFollowUpCount > 0)
        <section class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-[#fffcf5] p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex items-center gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-amber-900 sm:text-sm">{{ $needsFollowUpCount }} siswa memerlukan penguatan materi</h3>
                    <p class="text-[11px] text-amber-700/90">Periksa siswa dengan nilai akhir di bawah KKM {{ $kkm }} dan tindak lanjuti sesuai kebutuhannya.</p>
                </div>
            </div>
            <a href="#tabel-nilai" class="btn btn-primary shrink-0 !rounded-xl !px-4 !py-2 !text-xs">
                Lihat daftar siswa ↓
            </a>
        </section>
    @endif

    <!-- Tabel Rincian Nilai Siswa (Clean, Crisp, persis kolom mockup) -->
    <section id="tabel-nilai" class="card overflow-hidden !rounded-2xl border border-slate-100 shadow-sm scroll-mt-24">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Rincian nilai siswa</h2>
                <p class="mt-0.5 text-[11px] text-slate-400">Nilai komponen dan status kelulusan {{ $includeUnattempted ? 'tiap siswa di kelas ' . $quiz->schoolClass->name : 'siswa yang sudah mengerjakan kuis ini' }}.</p>
            </div>
            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                {{ $tableStudents->count() }} {{ $includeUnattempted ? 'siswa' : 'siswa sudah ujian' }}
            </span>
        </div>

        <div class="table-scroll" role="region" aria-label="Rincian nilai siswa, geser untuk melihat kolom lainnya" tabindex="0">
            <table class="data-table min-w-[760px]">
                <thead>
                    <tr>
                        <th class="!py-3.5 !pl-6 text-left !text-xs !font-bold">Nama siswa</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">NIS</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">Pilihan ganda</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">Esai</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">Nilai akhir</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">Ketuntasan</th>
                        <th class="!py-3.5 !pr-6 text-left !text-xs !font-bold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tableStudents as $student)
                        @php $attempt = $attempts->get($student->id); @endphp
                        <tr class="transition hover:bg-slate-50/70 @include('partials.remedial-row-class', ['attempt' => $attempt])">
                            <td class="!py-3.5 !pl-6 font-semibold text-slate-800">
                                {{ $student->name }}
                                @if($attempt?->isRemedial())
                                    <span class="mt-1 inline-block">
                                        @include('partials.remedial-attempt-badge', ['attempt' => $attempt])
                                    </span>
                                @endif
                            </td>
                            <td class="!py-3.5 font-mono text-xs text-slate-500">{{ $student->nis ?: '—' }}</td>
                            <td class="!py-3.5 text-xs text-slate-600">
                                @if($attempt?->mc_score !== null)
                                    <span class="font-semibold text-slate-700">{{ number_format($attempt->mc_score, 1, ',', '.') }}</span>
                                    <span class="text-slate-400">/ {{ $quiz->weight_mc }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="!py-3.5 text-xs text-slate-600">
                                @if($attempt?->essay_score !== null)
                                    <span class="font-semibold text-slate-700">{{ number_format($attempt->essay_score, 1, ',', '.') }}</span>
                                    <span class="text-slate-400">/ {{ $quiz->weight_essay }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="!py-3.5">
                                @if($attempt?->final_score !== null)
                                    <span class="text-sm font-extrabold text-[#17664e]">{{ number_format($attempt->final_score, 1, ',', '.') }}</span>
                                @else
                                    <span class="text-xs text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="!py-3.5">
                                @if($attempt?->final_score !== null)
                                    @if($attempt->final_score >= $kkm)
                                        <span class="badge badge-green !text-[11px] !font-bold">Tuntas</span>
                                    @else
                                        <span class="badge badge-amber !text-[11px] !font-bold">Remedial</span>
                                    @endif
                                @else
                                    <span class="text-xs text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="!py-3.5 !pr-6">
                                @if(!$attempt)
                                    <span class="text-xs text-slate-400">Belum mulai</span>
                                @elseif($attempt->status === 'in_progress')
                                    <span class="badge badge-blue !text-[11px]">Mengerjakan</span>
                                @elseif($attempt->status === 'grading_pending')
                                    <span class="badge badge-amber !text-[11px]">Menunggu penilaian</span>
                                @elseif($attempt->status === 'completed')
                                    <span class="badge badge-green !text-[11px]">Selesai</span>
                                @else
                                    <span class="badge badge-slate !text-[11px]">Dikumpulkan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-sm text-slate-400">{{ $includeUnattempted ? 'Tidak ada siswa terdaftar di kelas ini.' : 'Belum ada siswa yang sudah mengerjakan kuis ini.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@endsection

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    function quizPicker(quizzes, selectedQuizId, defaultPeriodKey = '') {
        return {
            open: false,
            search: '',
            periodFilter: defaultPeriodKey || '',
            classFilter: '',
            subjectFilter: '',
            sortBy: 'time_desc',
            selectedQuizId: Number(selectedQuizId),
            quizzes,

            get selectedQuiz() {
                return this.quizzes.find((option) => option.id === this.selectedQuizId) || null;
            },

            get visibleQuizzes() {
                const search = this.search.trim().toLocaleLowerCase();
                const matches = this.quizzes.filter((option) => {
                    const matchesSearch = !search || [
                        option.title,
                        option.class_name,
                        option.subject_name,
                        option.academic_year,
                        option.semester_label,
                    ].some((value) => value.toLocaleLowerCase().includes(search));

                    const matchesPeriod = !this.periodFilter || option.period_key === this.periodFilter;
                    const matchesClass = !this.classFilter || String(option.class_id) === this.classFilter;
                    const matchesSubject = !this.subjectFilter || String(option.subject_id) === this.subjectFilter;

                    return matchesSearch && matchesPeriod && matchesClass && matchesSubject;
                });

                return matches.sort((first, second) => this.sortBy === 'time_asc'
                        ? first.scheduled_at - second.scheduled_at
                        : second.scheduled_at - first.scheduled_at);
            },

            get selectedQuizIsVisible() {
                return this.visibleQuizzes.some((option) => option.id === this.selectedQuizId);
            },

            get selectedQuizLabel() {
                if (!this.selectedQuiz) return 'Pilih ujian';

                return this.selectedQuiz.subject_name + ' • ' + this.selectedQuiz.class_name + ' • ' + this.selectedQuiz.title;
            },

            get visibleQuizCount() {
                return this.visibleQuizzes.length;
            },

            get noVisibleQuizzes() {
                return this.visibleQuizzes.length === 0;
            },

            get statsDisabled() {
                return !this.selectedQuizIsVisible;
            },

            showPicker() {
                this.open = true;
            },

            closePicker() {
                this.open = false;
            },
        };
    }
</script>
@endpush
