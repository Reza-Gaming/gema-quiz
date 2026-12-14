@extends('layouts.app', ['title' => 'Analisis Butir Soal - ' . $quiz->title])

@section('content')
<div class="space-y-5">
    <section class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang guru</p>
            <h1 class="page-header-title">Analisis butir soal</h1>
            <p class="page-header-desc">{{ $quiz->title }} • {{ $quiz->schoolClass->name }} • {{ $quiz->subject->name }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('guru.quizzes.recap', $quiz) }}" class="btn btn-secondary">Kembali ke rekap</a>
        </div>
    </section>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Butir soal</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $items->count() }}</p>
            <p class="stat-card-sub !text-[10px]">Total butir dianalisis</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Peserta dinilai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $attemptCount }}</p>
            <p class="stat-card-sub !text-[10px]">Pengerjaan selesai</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">KKM acuan</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $kkm }}</p>
            <p class="stat-card-sub !text-[10px]">Ditetapkan guru</p>
        </div>
    </div>

    <div class="card flex flex-wrap gap-x-5 gap-y-1.5 p-4 text-[11px] text-slate-500">
        <span><strong class="text-slate-700">Tingkat kesukaran:</strong> &lt; 0,30 sukar • 0,30–0,70 sedang • &gt; 0,70 mudah</span>
        <span><strong class="text-slate-700">Daya pembeda:</strong> &lt; 0,20 jelek • 0,20–0,29 rendah • 0,30–0,39 cukup • ≥ 0,40 baik</span>
    </div>

    @if($items->isEmpty())
        <div class="card empty-state">
            <p class="font-semibold text-slate-600">Belum ada butir soal.</p>
            <p class="max-w-md text-xs text-slate-400">Tambahkan soal terlebih dahulu untuk melihat analisis.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($items as $item)
                <article class="card !rounded-xl p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-[#17664e]">Soal {{ $item['number'] }} • {{ $item['type'] }}</p>
                            <p class="mt-1 text-sm font-semibold leading-relaxed text-slate-800">{{ $item['text'] }}</p>
                        </div>
                        <span class="badge badge-slate shrink-0">{{ $item['responses'] }} jawaban</span>
                    </div>

                    @if($item['type'] === 'Pilihan ganda')
                        <div class="mt-3 grid gap-2 sm:grid-cols-3">
                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="text-[10px] text-slate-400">Tingkat kesukaran</p>
                                <p class="text-sm font-bold text-slate-800">
                                    {{ $item['difficulty'] !== null ? number_format($item['difficulty'], 2, ',', '.') : '—' }}
                                    @if($item['difficulty_label'])
                                        <span class="text-[10px] font-semibold text-[#17664e]">({{ $item['difficulty_label'] }})</span>
                                    @endif
                                </p>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="text-[10px] text-slate-400">Daya pembeda</p>
                                <p class="text-sm font-bold text-slate-800">
                                    {{ $item['discrimination'] !== null ? number_format($item['discrimination'], 2, ',', '.') : '—' }}
                                    @if($item['discrimination_label'])
                                        <span class="text-[10px] font-semibold text-[#17664e]">({{ $item['discrimination_label'] }})</span>
                                    @endif
                                </p>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="text-[10px] text-slate-400">Jawaban benar</p>
                                <p class="text-sm font-bold text-slate-800">{{ $item['correct_count'] }} / {{ $item['responses'] }}</p>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1.5">
                            @foreach($item['options'] as $option)
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-[11px] font-bold {{ $option['is_correct'] ? 'bg-[#17664e] text-white' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $option['label'] }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="truncate text-xs {{ $option['is_correct'] ? 'font-semibold text-[#17664e]' : 'text-slate-600' }}">{{ $option['text'] }}</p>
                                            <span class="shrink-0 text-[10px] font-semibold text-slate-500">{{ $option['count'] }} ({{ number_format($option['share'], 1, ',', '.') }}%)</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="text-[10px] text-slate-400">Rata-rata skor</p>
                                <p class="text-sm font-bold text-slate-800">
                                    {{ $item['average_score'] !== null ? number_format($item['average_score'], 2, ',', '.') : '—' }}
                                    <span class="text-[10px] font-medium text-slate-400">/ {{ number_format($item['max_score'], 1, ',', '.') }}</span>
                                </p>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="text-[10px] text-slate-400">Jawaban masuk</p>
                                <p class="text-sm font-bold text-slate-800">{{ $item['responses'] }}</p>
                            </div>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
