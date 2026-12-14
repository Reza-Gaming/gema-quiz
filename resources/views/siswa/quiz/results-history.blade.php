@extends('layouts.app', ['title' => 'Hasil & Nilai'])

@section('content')
@php
    $statusLabels = [
        'completed'      => ['label' => 'Selesai dinilai', 'class' => 'badge-green'],
        'grading_pending'=> ['label' => 'Menunggu penilaian', 'class' => 'badge-amber'],
        'submitted'      => ['label' => 'Dikumpulkan', 'class' => 'badge-blue'],
    ];
@endphp

<div class="space-y-6">

    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang siswa</p>
            <h1 class="page-header-title">Hasil & Nilai</h1>
            <p class="page-header-desc">Transkrip lengkap pengerjaan kuis, grafik perkembangan, dan statistik capaian belajar Anda.</p>
        </div>
    </div>

    {{-- Cetak Header --}}
    <div class="hidden print:block">
        <h2 class="text-lg font-bold">SMKS GEMA BANGSA</h2>
        <p class="text-xs">Transkrip Hasil & Statistik Kuis Siswa — {{ now()->translatedFormat('d F Y') }}</p>
    </div>

    <!-- 4 Kartu Metrik Utama -->
    <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        <div class="stat-card !rounded-2xl !p-4 sm:!p-5">
            <p class="stat-card-label !normal-case !tracking-normal">Kuis dinilai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $gradedAttempts->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Seluruh kuis pada mapel dan periode terpilih</p>
        </div>
        <div class="stat-card !rounded-2xl !p-4 sm:!p-5">
            <p class="stat-card-label !normal-case !tracking-normal">Rata-rata nilai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $averageScore !== null ? number_format($averageScore, 1, ',', '.') : '—' }}</p>
            <p class="stat-card-sub !text-[10px]">Skala 0–100</p>
        </div>
        <div class="stat-card !rounded-2xl !p-4 sm:!p-5">
            <p class="stat-card-label !normal-case !tracking-normal">Nilai tertinggi</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $highestScore !== null ? number_format((float) $highestScore, 1, ',', '.') : '—' }}</p>
            <p class="stat-card-sub !text-[10px]">Pencapaian terbaik</p>
        </div>
        <div class="stat-card !rounded-2xl !p-4 sm:!p-5">
            <p class="stat-card-label !normal-case !tracking-normal">Tuntas (KKM {{ $kkmLabel }})</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $passedCount }} <span class="text-xs font-semibold text-slate-400">/ {{ $gradedAttempts->count() }}</span></p>
            <p class="stat-card-sub !text-[10px]">{{ $passRate !== null ? number_format($passRate, 0, ',', '.') . '% tingkat ketuntasan' : 'Belum ada nilai' }}</p>
        </div>
    </div>

    <div class="print:hidden"
         x-data="studentResultsPicker(@js($quizOptions), {{ (int) ($selectedQuizId ?? 0) }}, {{ (int) $selectedAcademicYearId }}, {{ (int) ($subjectId ?? 0) }}, {{ (int) ($selectedSemesterId ?? 0) }}, @js($semesterOptions))"
         @keydown.escape.window="closePicker">
        <div class="card !rounded-2xl border border-slate-100 bg-white p-3 shadow-sm sm:p-3.5">
            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                <button type="button" @click="openPicker" aria-haspopup="dialog" :aria-expanded="open"
                    class="flex min-w-0 w-full items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left text-xs font-semibold text-slate-800 transition hover:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/20 sm:flex-1">
                    <span class="min-w-0">
                        <span class="block truncate text-xs font-semibold text-slate-800" x-text="selectedQuizLabel"></span>
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/></svg>
                </button>
                <div class="flex flex-wrap items-center gap-2 text-[11px] sm:shrink-0">
                    <span class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 font-bold text-[#17664e]">
                        {{ $academicYearOptions->firstWhere('id', $selectedAcademicYearId)?->name ?? 'Semua tahun ajaran' }}
                    </span>
                    <span class="inline-flex items-center rounded-lg bg-teal-50 px-3 py-1.5 font-medium text-teal-700">
                        {{ collect($semesterOptions)->firstWhere('id', $selectedSemesterId)['name'] ?? 'Semua semester' }}
                    </span>
                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1.5 font-medium text-slate-600">
                        {{ $subjectOptions->firstWhere('id', $subjectId)?->name ?? 'Semua mata pelajaran' }}
                    </span>
                </div>
            </div>
        </div>

        <div x-show="open" x-cloak x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">
            <button type="button" class="fixed inset-0 bg-slate-950/50 backdrop-blur-sm" aria-label="Tutup pop-up filter" @click="closePicker"></button>
            <section role="dialog" aria-modal="true" aria-labelledby="student-quiz-picker-title"
                     class="relative flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="student-quiz-picker-title" class="text-lg font-extrabold text-slate-800">Pilih ujian</h2>
                        <p class="mt-1 text-xs text-slate-500">Filter berdasarkan periode dan mata pelajaran, lalu urutkan waktu ujian.</p>
                    </div>
                    <button type="button" @click="closePicker" aria-label="Tutup pop-up filter"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </header>

                <form action="{{ route('siswa.results.index') }}" method="GET" class="flex min-h-0 flex-1 flex-col">
                    <input type="hidden" name="quiz_id" :value="selectedQuizId">
                    <input type="hidden" name="academic_year_id" :value="selectedAcademicYearFilter">
                    <input type="hidden" name="semester_id" :value="selectedSemesterFilter">
                    <div class="grid gap-3 border-b border-slate-100 px-5 py-4 sm:grid-cols-2 lg:grid-cols-3 sm:px-6">
                        <label class="relative block sm:col-span-2 lg:col-span-3">
                            <span class="sr-only">Cari ujian</span>
                            <svg class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m20 20-4-4"/></svg>
                            <input type="search" x-model="search" placeholder="Cari nama ujian atau mata pelajaran"
                                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/15">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">Filter tahun ajaran &amp; semester</span>
                            <span class="relative mt-1 block">
                                <select x-model="periodFilter" @change="syncFilters"
                                        class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-3 pr-9 text-xs font-semibold text-slate-700 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/15">
                                    <option value="">Semua periode</option>
                                    @foreach($academicYearOptions as $academicYear)
                                        <option value="year:{{ $academicYear->id }}"
                                            @selected(! $selectedSemesterId && (string) $selectedAcademicYearId === (string) $academicYear->id)>
                                            {{ $academicYear->name }} • Semua semester
                                        </option>
                                    @endforeach
                                    @foreach($semesterOptions as $semester)
                                        <option value="semester:{{ $semester['id'] }}" @selected((string) $selectedSemesterId === (string) $semester['id'])>
                                            {{ $semester['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m7 10 5 5 5-5"/></svg>
                            </span>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">Filter mata pelajaran</span>
                            <span class="relative mt-1 block">
                                <select name="subject_id" x-model="subjectFilter" @change="syncFilters"
                                        class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-3 pr-9 text-xs font-semibold text-slate-700 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/15">
                                    <option value="">Semua mata pelajaran</option>
                                    @foreach($subjectOptions as $subject)
                                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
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
                                       :class="selectedQuizId === String(option.id) ? 'border-[#17664e] bg-emerald-50/60 ring-1 ring-[#17664e]/20' : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'">
                                    <input type="radio" :value="String(option.id)" x-model="selectedQuizId" class="peer sr-only">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 bg-white transition"
                                          :class="selectedQuizId === String(option.id) ? 'border-[#17664e]' : 'border-slate-300 group-hover:border-slate-400'" aria-hidden="true">
                                        <span class="h-2.5 w-2.5 rounded-full bg-[#17664e] transition"
                                              :class="selectedQuizId === String(option.id) ? 'scale-100 opacity-100' : 'scale-0 opacity-0'"></span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-bold text-slate-800" x-text="option.title"></span>
                                        <span class="mt-1 flex flex-wrap gap-x-2 gap-y-1 text-[11px] text-slate-500">
                                            <span x-text="option.subject_name"></span>
                                            <span>•</span>
                                            <span x-text="option.class_name"></span>
                                            <span>•</span>
                                            <span x-text="option.period_label"></span>
                                            <span>•</span>
                                            <span x-text="option.submitted_at"></span>
                                        </span>
                                        <span class="mt-1 flex flex-wrap gap-2 text-[10px] font-semibold">
                                            <span class="rounded-md bg-slate-100 px-2 py-1 text-slate-600" x-text="option.status"></span>
                                            <span x-show="option.score" class="rounded-md bg-emerald-50 px-2 py-1 text-[#17664e]" x-text="'Nilai: ' + option.score"></span>
                                        </span>
                                    </span>
                                </label>
                            </template>
                        </div>
                        <div x-show="noVisibleQuizzes" class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center text-xs text-slate-400">
                            Tidak ada ujian untuk filter ini.
                        </div>
                    </div>

                    <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-4 sm:px-6">
                        <a href="{{ route('siswa.results.index') }}" class="btn btn-secondary h-10 !rounded-xl !px-4 text-xs font-bold">Reset</a>
                        <button type="button" @click="closePicker" class="btn btn-secondary h-10 !rounded-xl !px-4 text-xs font-bold">Batal</button>
                        <button type="submit" :disabled="!selectedQuizIsVisible"
                                class="btn btn-primary h-10 !rounded-xl !px-5 text-xs font-bold disabled:cursor-not-allowed disabled:opacity-50">Tampilkan statistik</button>
                    </footer>
                </form>
            </section>
        </div>
    </div>

    @if(($unpublishedCount ?? 0) > 0 || ($pendingCount ?? 0) > 0)
        <div class="space-y-2 print:hidden">
            @if(($unpublishedCount ?? 0) > 0)
                <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs leading-relaxed text-blue-800">
                    {{ $unpublishedCount }} nilai sudah dinilai tetapi belum diumumkan guru. Nilai tersebut belum dimasukkan ke statistik.
                </div>
            @endif
            @if(($pendingCount ?? 0) > 0)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
                    {{ $pendingCount }} pengerjaan masih menunggu penilaian dan akan diperhitungkan setelah nilai diterbitkan.
                </div>
            @endif
        </div>
    @endif

    <!-- Grafik Statistik Nilai (Sebaran Nilai & Tren Kemajuan Belajar Siswa) -->
    <section class="grid min-w-0 gap-5 lg:grid-cols-2 print:hidden">
        <!-- Sebaran Nilai Histogram -->
        <article class="card min-w-0 !rounded-2xl p-5 sm:p-6 border border-slate-100 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Sebaran nilai pribadi</h2>
                        <p class="mt-0.5 text-[11px] text-slate-400">Seluruh kuis pada mapel dan periode terpilih.</p>
                    </div>
                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-[#17664e]">Distribusi</span>
                </div>

                @if($gradedAttempts->isEmpty())
                    <div class="mt-6 rounded-xl border border-dashed border-slate-200 px-4 py-12 text-center text-xs text-slate-400">
                        Statistik akan tersedia setelah nilai kuis diumumkan oleh guru.
                    </div>
                @else
                    @php
                        $rangeColors = [
                        '0–59' => 'rgb(247, 251, 36)',
                        '60–74' => 'rgb(194, 245, 11)',
                        '75–84' => 'rgb(16, 185, 129)',
                        '85–100' => 'rgb(23, 102, 78)',
                        ];
                    @endphp
                    <div class="mt-6 flex h-40 items-end justify-between gap-3 border-b border-slate-100 pb-2 sm:gap-6">
                        @foreach($scoreDistribution as $range => $count)
                            @php
                                $barHeight = $count > 0 ? max(14, ($count / $maxDistribution) * 120) : 4;
                                $barColor = $count > 0 ? $rangeColors[$range] : '#e2e8f0';
                            @endphp
                            <div class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5">
                                <span class="text-xs font-bold text-slate-700 transition group-hover:scale-110">{{ $count }}</span>
                                <svg class="h-[120px] w-full max-w-[56px] flex-none overflow-visible transition-all duration-300 group-hover:opacity-85" viewBox="0 0 56 120" aria-hidden="true">
                                    <rect x="0" y="{{ 120 - $barHeight }}" width="56" height="{{ $barHeight }}" rx="8" fill="{{ $barColor }}" />
                                </svg>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2.5 grid grid-cols-4 gap-2 text-center text-[11px] font-semibold text-slate-500">
                        @foreach($scoreDistribution as $range => $count)
                            <span>{{ $range }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-[10px] text-slate-400">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-400"></span> Di bawah KKM</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-[#17664e]"></span> Tuntas</span>
            </div>
        </article>

        <!-- Tren Kemajuan Nilai (SVG Line Chart Sesuai Template Standar Recap) -->
        <article class="card min-w-0 !rounded-2xl p-5 sm:p-6 border border-slate-100 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Perkembangan nilai</h2>
                        <p class="mt-0.5 text-[11px] text-slate-400">Hingga 6 kuis terakhir yang sudah selesai dinilai.</p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-[#17664e]">Tren</span>
                </div>

                @if($trendData->isEmpty())
                    <div class="mt-6 rounded-xl border border-dashed border-slate-200 px-4 py-12 text-center text-xs text-slate-400">
                        Grafik tren akan tampil setelah Anda memiliki kuis yang sudah dinilai.
                    </div>
                @else
                    @php
                        $n = count($trendData);
                        $trendSegments = [];
                        $trendPoints = [];
                        $previousPoint = null;
                        $kkmRef = 75; // Rujukan KKM default tampilan

                        foreach ($trendData as $idx => $t) {
                            $x = $n > 1 ? 48 + ($idx / ($n - 1)) * 592 : 334;
                            $score = max(0, min(100, (float) $t['score']));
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
                                'title' => $t['full_title'],
                                'score' => $score,
                                'label' => $scoreLabel,
                                'is_passed' => $t['is_passed'],
                            ];
                            $previousPoint = $point;
                        }
                        $kkmLineY = 174 - ($kkmRef * 1.5);
                    @endphp

                    <div class="mt-6 h-40 w-full overflow-hidden">
                        <svg class="h-full w-full" viewBox="0 0 660 205" role="img" aria-label="Grafik nilai kuis siswa">
                            <!-- Garis Grid Horizontal -->
                            @foreach([24, 61.5, 99, 136.5, 174] as $gIndex => $gy)
                                <line x1="48" y1="{{ $gy }}" x2="640" y2="{{ $gy }}"
                                      stroke="{{ $gIndex === 1 ? '#86b8a7' : '#e2e8f0' }}"
                                      stroke-width="1"
                                      @if($gIndex === 1) stroke-dasharray="5 5" @endif />
                                <text x="0" y="{{ $gy + 4 }}" fill="#94a3b8" font-size="10">{{ 100 - ($gIndex * 25) }}</text>
                            @endforeach

                            <!-- Polyline Jalur Nilai -->
                            <polyline points="{{ implode(' ', $trendSegments) }}" fill="none" stroke="#17664e"
                                      stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />

                            <!-- Titik / Bulatan Nilai -->
                            @foreach($trendPoints as $point)
                                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="16"
                                        fill="{{ $point['is_passed'] ? '#17664e' : '#e11d48' }}"
                                        stroke="#ffffff" stroke-width="2">
                                    <title>{{ $point['title'] }}: {{ number_format($point['score'], 1, ',', '.') }}</title>
                                </circle>
                                <text x="{{ $point['x'] }}" y="{{ $point['y'] }}" text-anchor="middle" dominant-baseline="central"
                                      font-size="10" font-weight="700" fill="#ffffff">
                                    {{ $point['label'] }}
                                </text>
                            @endforeach
                            <text x="580" y="{{ round($kkmLineY - 6, 1) }}" fill="#17664e" font-size="10" font-weight="600">KKM {{ $kkmRef }}</text>
                        </svg>
                    </div>

                    <!-- Label X Tiap Kuis -->
                    <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-[10px] font-semibold text-slate-500">
                        @foreach($trendData as $idx => $t)
                            <div class="max-w-[70px] truncate text-center" title="{{ $t['full_title'] }}">
                                {{ $t['short_title'] }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[10px] text-slate-400">
                <span>Garis putus-putus: Standar KKM (75)</span>
                <span class="font-semibold text-emerald-700">{{ $trendData->count() }} kuis dianalisis</span>
            </div>
        </article>
    </section>

    <!-- Tabel Riwayat & Hasil Ujian -->
    <div class="card overflow-hidden !rounded-2xl border border-slate-100 shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Daftar Pengerjaan Kuis</h2>
                <p class="mt-0.5 text-xs text-slate-400">Rincian nilai pilihan ganda, esai, dan status untuk ujian yang dipilih.</p>
            </div>
            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                {{ $attempts->total() }} pengerjaan
            </span>
        </div>

        @if($attempts->isEmpty())
            <div class="px-4 py-12 text-center text-xs text-slate-400">
                Tidak ada pengerjaan kuis yang sesuai dengan filter.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table min-w-[760px]">
                    <thead>
                        <tr>
                            <th class="!py-3.5 !pl-6 text-left !text-xs !font-bold">Kuis & Mapel</th>
                            <th class="!py-3.5 text-left !text-xs !font-bold">Waktu Pengumpulan</th>
                            <th class="!py-3.5 text-left !text-xs !font-bold">Status</th>
                            <th class="!py-3.5 text-right !text-xs !font-bold">Nilai PG</th>
                            <th class="!py-3.5 text-right !text-xs !font-bold">Nilai Esai</th>
                            <th class="!py-3.5 text-right !text-xs !font-bold">Nilai Akhir</th>
                            <th class="!py-3.5 !pr-6 text-right !text-xs !font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($attempts as $attempt)
                            @php
                                $meta = $statusLabels[$attempt->status] ?? ['label' => ucfirst($attempt->status), 'class' => 'badge-slate'];
                                $hidden = ! $attempt->quiz->show_result;
                                $attemptKkm = $attempt->quiz->teacher?->kkmValue() ?? 75;
                            @endphp
                            <tr class="transition hover:bg-slate-50/70 @include('partials.remedial-row-class', ['attempt' => $attempt])">
                                <td class="!py-3.5 !pl-6">
                                    <p class="text-xs font-bold text-slate-800">{{ $attempt->quiz->title }}</p>
                                    <span class="text-[11px] text-slate-500">{{ $attempt->quiz->subject->name }}</span>
                                    @if($attempt->isRemedial())
                                        <span class="mt-1 inline-block">
                                            @include('partials.remedial-attempt-badge', ['attempt' => $attempt])
                                        </span>
                                    @endif
                                </td>
                                <td class="!py-3.5 text-xs text-slate-500">{{ $attempt->submitted_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="!py-3.5"><span class="badge {{ $meta['class'] }} !text-[11px]">{{ $meta['label'] }}</span></td>
                                <td class="!py-3.5 text-right text-xs font-semibold text-slate-700">
                                    {{ $hidden ? '—' : ($attempt->mc_score !== null ? number_format((float) $attempt->mc_score, 1, ',', '.') : '—') }}
                                </td>
                                <td class="!py-3.5 text-right text-xs font-semibold text-slate-700">
                                    {{ $hidden ? '—' : ($attempt->essay_score !== null ? number_format((float) $attempt->essay_score, 1, ',', '.') : '—') }}
                                </td>
                                <td class="!py-3.5 text-right">
                                    @if($hidden)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold italic text-slate-400">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            Disembunyikan
                                        </span>
                                    @elseif($attempt->final_score !== null)
                                        <span class="text-base font-extrabold {{ (float) $attempt->final_score >= $attemptKkm ? 'text-[#17664e]' : 'text-rose-600' }}">{{ number_format((float) $attempt->final_score, 1, ',', '.') }}</span>
                                    @elseif($attempt->status === 'grading_pending')
                                        <span class="text-[11px] font-semibold italic text-amber-600">Dalam proses</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="!py-3.5 !pr-6 text-right">
                                    <a href="{{ route('siswa.attempts.result', $attempt) }}" class="btn btn-secondary !rounded-xl !px-3 !py-1.5 !text-xs">
                                        {{ $attempt->quiz->show_result ? 'Lihat hasil →' : 'Lihat status →' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($attempts->hasPages())
                <div class="border-t border-slate-100 px-5 py-3 print:hidden">{{ $attempts->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection

@push('styles')
<style nonce="{{ Vite::cspNonce() }}">
    @media print {
        aside, header, footer, .print\:hidden { display: none !important; }
        .lg\:pl-\[260px\] { padding-left: 0 !important; }
        body { background: #fff !important; }
        .card { border: 1px solid #e2e8f0 !important; box-shadow: none !important; }
    }
</style>
@endpush

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    function studentResultsPicker(quizzes, selectedQuizId, academicYearId, subjectId, semesterId, semesters) {
        return {
            open: false,
            search: '',
            periodFilter: semesterId ? 'semester:' + semesterId : (academicYearId ? 'year:' + academicYearId : ''),
            subjectFilter: subjectId ? String(subjectId) : '',
            sortBy: 'time_desc',
            selectedQuizId: selectedQuizId ? String(selectedQuizId) : '',
            quizzes,
            semesters,

            get selectedAcademicYearFilter() {
                if (this.periodFilter.startsWith('year:')) return this.periodFilter.slice(5);
                if (this.periodFilter.startsWith('semester:')) {
                    const semesterId = this.periodFilter.slice(9);
                    return this.semesters.find((semester) => String(semester.id) === semesterId)?.academic_year_id || '';
                }

                return '';
            },

            get selectedSemesterFilter() {
                return this.periodFilter.startsWith('semester:') ? this.periodFilter.slice(9) : '';
            },

            get visibleQuizzes() {
                const search = this.search.trim().toLocaleLowerCase();

                const matches = this.quizzes.filter((quiz) => {
                    const matchesSearch = !search || [
                        quiz.title,
                        quiz.subject_name,
                        quiz.class_name,
                        quiz.period_label,
                    ].some((value) => value.toLocaleLowerCase().includes(search));
                    const [periodType, periodId] = this.periodFilter.split(':');
                    const matchesPeriod = !this.periodFilter
                        || (periodType === 'year' && String(quiz.academic_year_id) === periodId)
                        || (periodType === 'semester' && String(quiz.semester_id) === periodId);
                    const matchesSubject = !this.subjectFilter || String(quiz.subject_id) === this.subjectFilter;

                    return matchesSearch && matchesPeriod && matchesSubject;
                });

                return matches.sort((first, second) => this.sortBy === 'time_asc'
                    ? first.scheduled_at - second.scheduled_at
                    : second.scheduled_at - first.scheduled_at);
            },

            get visibleQuizCount() {
                return this.visibleQuizzes.length;
            },

            get selectedQuizIsVisible() {
                return Boolean(this.selectedQuizId)
                    && this.visibleQuizzes.some((quiz) => String(quiz.id) === this.selectedQuizId);
            },

            get selectedQuizLabel() {
                if (!this.selectedQuizId) return 'Pilih ujian';

                const quiz = this.quizzes.find((option) => String(option.id) === this.selectedQuizId);

                return quiz
                    ? quiz.subject_name + ' • ' + quiz.class_name + ' • ' + quiz.title
                    : 'Pilih ujian';
            },

            get noVisibleQuizzes() {
                return this.visibleQuizzes.length === 0;
            },

            syncFilters() {
                if (!this.selectedQuizIsVisible) this.selectedQuizId = '';
            },

            openPicker() {
                this.open = true;
            },

            closePicker() {
                this.open = false;
            },
        };
    }
</script>
@endpush
