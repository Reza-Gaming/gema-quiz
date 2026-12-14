@extends('layouts.app', ['title' => 'Ubah Nilai Komponen - ' . $attempt->student->name])

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div class="page-header">
        <div>
            <a href="{{ route('guru.quizzes.attempts.index', $attempt->quiz_id) }}" class="mb-1 inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Kembali ke peserta
            </a>
            <h1 class="page-header-title">Ubah Nilai Komponen</h1>
            <p class="page-header-desc">{{ $attempt->student->name }} • {{ $attempt->quiz->title }}</p>
        </div>
        <span class="badge badge-green">Selesai</span>
    </div>

    <section class="card space-y-5 p-5 sm:p-6">
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-relaxed text-blue-900">
            Nilai di bawah adalah kontribusi akhir untuk komponen pilihan ganda dan esai. Perubahan disimpan sebagai koreksi manual, tidak mengubah jawaban atau nilai per soal. Nilai akhir merupakan jumlah kedua komponen.
        </div>

        <form action="{{ route('guru.attempts.scores.update', $attempt) }}" method="POST" class="space-y-5"
              x-data="scoreEditor" data-mc="{{ old('mc_score', $mcScore) }}" data-essay="{{ old('essay_score', $essayScore) }}">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 p-4">
                    <label for="mc_score" class="block text-xs font-bold uppercase tracking-wide text-slate-600">Pilihan ganda</label>
                    <p class="mt-1 text-[11px] text-slate-500">Maksimal {{ number_format($scoreLimits['mc'], 2, ',', '.') }} poin</p>
                    <div class="mt-3 flex items-center gap-2">
                        <input id="mc_score" name="mc_score" type="number" step="0.01" min="0"
                               max="{{ number_format($scoreLimits['mc'], 2, '.', '') }}"
                               value="{{ old('mc_score', $mcScore) }}" x-model.number="mc" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-lg font-bold text-slate-800 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/20">
                        <span class="text-sm font-semibold text-slate-400">/ {{ number_format($scoreLimits['mc'], 2, ',', '.') }}</span>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 p-4">
                    <label for="essay_score" class="block text-xs font-bold uppercase tracking-wide text-slate-600">Esai</label>
                    <p class="mt-1 text-[11px] text-slate-500">Maksimal {{ number_format($scoreLimits['essay'], 2, ',', '.') }} poin</p>
                    <div class="mt-3 flex items-center gap-2">
                        <input id="essay_score" name="essay_score" type="number" step="0.01" min="0"
                               max="{{ number_format($scoreLimits['essay'], 2, '.', '') }}"
                               value="{{ old('essay_score', $essayScore) }}" x-model.number="essay" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-lg font-bold text-slate-800 focus:border-[#17664e] focus:outline-none focus:ring-2 focus:ring-[#17664e]/20">
                        <span class="text-sm font-semibold text-slate-400">/ {{ number_format($scoreLimits['essay'], 2, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between rounded-xl bg-[#edf4eb] px-4 py-3">
                <span class="text-sm font-bold text-[#174c3c]">Nilai akhir</span>
                <span class="text-xl font-extrabold text-[#17664e]"
                      x-text="(Number(mc || 0) + Number(essay || 0)).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 })"></span>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <button type="submit" name="action" value="automatic" formnovalidate
                        class="btn btn-secondary !whitespace-normal text-center">
                    Gunakan Nilai Otomatis
                </button>
                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                    <a href="{{ route('guru.quizzes.attempts.index', $attempt->quiz_id) }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" name="action" value="manual" class="btn btn-primary">Simpan Nilai</button>
                </div>
            </div>
        </form>
    </section>
</div>
@endsection
