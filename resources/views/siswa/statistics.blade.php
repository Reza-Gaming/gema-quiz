@extends('layouts.app', ['title' => 'Statistik Nilai'])

@section('content')
<div class="space-y-6">
    <section class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang siswa</p>
            <h1 class="page-header-title">Statistik nilai</h1>
            <p class="page-header-desc">Rangkuman perkembangan nilai pribadi dari kuis yang hasilnya sudah diumumkan.</p>
        </div>
        <a href="{{ route('siswa.results.index') }}" class="btn btn-secondary shrink-0">
            Lihat semua hasil
            <span aria-hidden="true">→</span>
        </a>
    </section>

    <form action="{{ route('siswa.statistics.index') }}" method="GET" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="grid w-full gap-3 sm:max-w-xl sm:grid-cols-2">
            @include('partials.semester-filter', [
                'wrapperClass' => 'w-full',
                'emptyLabel' => 'Semua periode',
            ])
            <div>
                <label for="statistics-subject" class="mb-1.5 block text-[11px] font-semibold text-slate-600">Filter mata pelajaran</label>
                <select id="statistics-subject" name="subject_id" class="form-select h-10">
                    <option value="">Semua mata pelajaran</option>
                    @foreach($subjectOptions as $subject)
                        <option value="{{ $subject->id }}" @selected((string) $subjectId === (string) $subject->id)>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary h-10">Terapkan</button>
            @if($subjectId || request()->has('semester_id'))
                <a href="{{ route('siswa.statistics.index') }}" class="btn btn-secondary h-10">Reset</a>
            @endif
        </div>
    </form>

    @if($unpublishedCount > 0 || $pendingCount > 0)
        <div class="space-y-2">
            @if($unpublishedCount > 0)
                <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs leading-relaxed text-blue-800">
                    Ada {{ $unpublishedCount }} nilai yang belum diumumkan guru. Nilai tersebut belum dimasukkan ke statistik.
                </div>
            @endif
            @if($pendingCount > 0)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
                    {{ $pendingCount }} pengerjaan masih menunggu penilaian dan akan diperhitungkan setelah nilai diterbitkan.
                </div>
            @endif
        </div>
    @endif

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <article class="stat-card !rounded-2xl !p-4 sm:!p-5">
            <p class="stat-card-label !normal-case !tracking-normal">Kuis dinilai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $gradedAttempts->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Nilai yang sudah diumumkan</p>
        </article>
        <article class="stat-card !rounded-2xl !p-4 sm:!p-5">
            <p class="stat-card-label !normal-case !tracking-normal">Rata-rata nilai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">
                {{ $averageScore !== null ? number_format($averageScore, 1, ',', '.') : '—' }}
            </p>
            <p class="stat-card-sub !text-[10px]">Skala 0–100</p>
        </article>
        <article class="stat-card !rounded-2xl !p-4 sm:!p-5">
            <p class="stat-card-label !normal-case !tracking-normal">Nilai tertinggi</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">
                {{ $highestScore !== null ? number_format((float) $highestScore, 1, ',', '.') : '—' }}
            </p>
            <p class="stat-card-sub !text-[10px]">Pencapaian terbaik</p>
        </article>
        <article class="stat-card !rounded-2xl !p-4 sm:!p-5">
            <p class="stat-card-label !normal-case !tracking-normal">Ketuntasan (KKM {{ $kkmLabel }})</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">
                {{ $passRate !== null ? number_format($passRate, 1, ',', '.') . '%' : '—' }}
            </p>
            <p class="stat-card-sub !text-[10px]">{{ $passedCount }} dari {{ $gradedAttempts->count() }} kuis tuntas</p>
        </article>
    </section>

    <section class="grid min-w-0 gap-5 lg:grid-cols-2">
        <article class="card min-w-0 !rounded-2xl p-5 sm:p-6">
            <div class="mb-5">
                <h2 class="text-sm font-bold text-slate-800">Sebaran nilai pribadi</h2>
                <p class="mt-1 text-[11px] text-slate-400">Jumlah kuis di setiap rentang nilai.</p>
            </div>

            @if($gradedAttempts->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center text-xs text-slate-500">
                    Statistik akan tersedia setelah nilai kuis diumumkan.
                </div>
            @else
                @php
                    $rangeColors = [
                        '0–59' => 'rgb(247, 251, 36)',
                        '60–74' => 'rgb(194, 245, 11)',
                        '75–84' => '#10b981',
                        '85–100' => '#17664e',
                    ];
                @endphp
                <div class="mt-5 flex h-40 items-end justify-between gap-3 border-b border-slate-100 pb-2 sm:gap-6">
                    @foreach($scoreDistribution as $range => $count)
                        @php
                            $barHeight = $count > 0 ? max(14, ($count / $maxDistribution) * 120) : 4;
                            $barColor = $count > 0 ? $rangeColors[$range] : '#e2e8f0';
                        @endphp
                        <div class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5">
                            <span class="text-xs font-bold text-slate-700">{{ $count }}</span>
                            <svg class="h-[120px] w-full max-w-[56px] flex-none overflow-visible transition-all duration-300 group-hover:opacity-80" viewBox="0 0 56 120" aria-hidden="true">
                                <rect x="0" y="{{ 120 - $barHeight }}" width="56" height="{{ $barHeight }}" rx="8" fill="{{ $barColor }}" />
                            </svg>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 grid grid-cols-4 gap-2 text-center text-[10px] font-semibold text-slate-500 sm:text-[11px]">
                    @foreach($scoreDistribution as $range => $count)
                        <span>{{ $range }}</span>
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-[10px] text-slate-400">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-400"></span>@if($kkm !== null) Di bawah KKM (&lt; {{ $kkm }}) @else Di bawah KKM guru @endif</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>@if($kkm !== null) Tuntas (≥ {{ $kkm }}) @else Tuntas sesuai KKM guru @endif</span>
                </div>
            @endif
        </article>

        <article class="card min-w-0 !rounded-2xl p-5 sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Perkembangan nilai</h2>
                    <p class="mt-1 text-[11px] text-slate-400">Hingga 6 nilai terakhir yang sudah diumumkan.</p>
                </div>
                <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-[#17664e]">Nilai saya</span>
            </div>

            @if($trendData->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center text-xs text-slate-500">
                    Grafik akan tampil setelah Anda memiliki nilai yang diumumkan.
                </div>
            @else
                <svg class="h-52 min-w-0 w-full overflow-hidden" viewBox="0 0 660 205" role="img" aria-label="Grafik perkembangan nilai pribadi">
                    @foreach([24, 61.5, 99, 136.5, 174] as $index => $y)
                        <line x1="48" y1="{{ $y }}" x2="640" y2="{{ $y }}" stroke="{{ $index === 1 ? '#86b8a7' : '#e2e8f0' }}" stroke-width="1" @if($index === 1 && $kkmLine === 75) stroke-dasharray="5 5" @endif />
                        <text x="0" y="{{ $y + 4 }}" fill="#94a3b8" font-size="10">{{ 100 - ($index * 25) }}</text>
                    @endforeach
                    @if($kkmLine !== 75)
                        <line x1="48" y1="{{ round(24 + ((100 - $kkmLine) * 1.5), 1) }}" x2="640" y2="{{ round(24 + ((100 - $kkmLine) * 1.5), 1) }}" stroke="#86b8a7" stroke-width="1" stroke-dasharray="5 5" />
                    @endif
                    <polyline points="{{ $chartPoints }}" fill="none" stroke="#17664e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    @foreach($trendData as $point)
                        <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="5" fill="#17664e" stroke="#fff" stroke-width="2">
                            <title>{{ $point['title'] }}: {{ number_format($point['score'], 1, ',', '.') }}</title>
                        </circle>
                    @endforeach
                    <text x="580" y="{{ round(24 + ((100 - $kkmLine) * 1.5) - 6, 1) }}" fill="#17664e" font-size="10" font-weight="600">KKM {{ $kkmLine }}</text>
                </svg>

                <div class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                    @foreach($trendData->reverse() as $point)
                        <div class="flex min-w-0 items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-700">{{ $point['title'] }}</p>
                                <p class="truncate text-[10px] text-slate-400">{{ $point['subject'] }} · {{ $point['date'] }}</p>
                            </div>
                            <span class="shrink-0 font-extrabold {{ $point['passed'] ? 'text-[#17664e]' : 'text-amber-600' }}">
                                {{ number_format($point['score'], 1, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
    </section>
</div>
@endsection
