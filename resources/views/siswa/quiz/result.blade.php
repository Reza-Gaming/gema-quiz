@extends('layouts.app', ['title' => 'Hasil Evaluasi - ' . $attempt->quiz->title])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <!-- Submission Confirmation Header -->
    <div class="card p-6 sm:p-8 text-center space-y-3 {{ $autoSubmitted ? 'border-rose-200' : '' }}">
        <div class="w-14 h-14 rounded-full flex items-center justify-center mx-auto shadow-sm {{ $autoSubmitted ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600' }}">
            @if($autoSubmitted)
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            @else
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            @endif
        </div>

        @if($autoSubmitted)
            <h1 class="text-2xl font-bold text-rose-700">Ujian Dikumpulkan Otomatis</h1>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                Ujian dihentikan otomatis sesuai pengaturan pengawasan ujian. Jawaban yang sudah tersimpan telah dikirim ke server.
            </p>
        @else
            <h1 class="text-2xl font-bold text-slate-800">Ujian Telah Berhasil Dikumpulkan</h1>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                Terima kasih telah mengerjakan evaluasi ini dengan mandiri dan jujur. Jawaban Anda telah tersimpan di server.
            </p>
        @endif
    </div>

    <!-- Quiz Details & Score Card -->
    <div class="card p-6 sm:p-8 space-y-6">
        <div>
            <div class="flex items-center space-x-2 mb-1">
                <span class="px-2 py-0.5 rounded bg-slate-100 text-xs font-mono font-bold text-slate-700">
                    {{ $attempt->quiz->subject->code }}
                </span>
                <span class="text-xs text-slate-400">&bull;</span>
                <span class="text-xs text-slate-500">Pengampu: {{ $attempt->quiz->teacher->name }}</span>
            </div>
            <h2 class="text-xl font-bold text-slate-800">{{ $attempt->quiz->title }}</h2>
            <div class="text-xs text-slate-500 mt-2 flex flex-wrap gap-x-4 gap-y-1">
                <span>Mulai: <strong class="text-slate-700">{{ $attempt->started_at->format('d/m/Y H:i') }}</strong></span>
                <span>Dikumpulkan: <strong class="text-slate-700">{{ $attempt->submitted_at?->format('d/m/Y H:i') ?? '-' }}</strong></span>
            </div>
        </div>

        <!-- Result Box According to PRD 6.4 & AC-08 -->
        @if(! $attempt->quiz->show_result)
            <!-- Guru menyembunyikan nilai sampai diumumkan -->
            <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200 text-center space-y-3">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider">
                    <span>Nilai Disembunyikan</span>
                </div>
                <h3 class="text-lg font-bold text-slate-800">Jawaban Anda Sudah Diterima</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                    Guru pengampu menyembunyikan nilai untuk sementara. Nilai akhir akan terlihat di halaman ini setelah guru menampilkannya.
                </p>
            </div>
        @elseif($attempt->status === 'grading_pending')
            <!-- Kondisi: Ada esai yang belum selesai dinilai oleh guru -->
            <div class="p-6 rounded-2xl bg-amber-50 border border-amber-200 text-center space-y-3">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Menunggu Penilaian Guru</span>
                </div>
                <h3 class="text-lg font-bold text-amber-900">Penilaian Lembar Esai Sedang Berlangsung</h3>
                <p class="text-xs text-amber-800/80 max-w-md mx-auto leading-relaxed">
                    Kuis ini memiliki komponen butir soal esai (Bobot efektif: {{ number_format($scoreLimits['essay'], 0, ',', '.') }}%). Sesuai aturan PRD SMKS GEMA BANGSA, nilai akhir akan dipublikasikan setelah guru selesai mengoreksi seluruh jawaban esai Anda.
                </p>
            </div>
        @else
            <!-- Kondisi: Penilaian Lengkap (Completed) -->
            <div class="p-6 rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-white text-center shadow-lg space-y-2">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-100 block">Nilai Akhir Ujian</span>
                <div class="text-5xl font-black tracking-tight">{{ number_format((float) $attempt->final_score, 2, ',', '.') }}</div>
                <span class="text-xs text-emerald-100 block">Skala 0 - 100</span>
            </div>

            <!-- Breakdown Skor PG & Esai Sesuai Formula PRD 6.4 -->
            <div class="grid {{ $scoreLimits['has_mc'] && $scoreLimits['has_essay'] ? 'grid-cols-2' : 'grid-cols-1' }} gap-4">
                @if($scoreLimits['has_mc'])
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Kontribusi Pilihan Ganda</span>
                        <div class="text-xl font-extrabold text-slate-800 mt-1">
                            {{ $attempt->mc_score !== null ? number_format((float) $attempt->mc_score, 2, ',', '.') : '0' }} <span class="text-xs font-medium text-slate-500">/ {{ number_format($scoreLimits['mc'], 0, ',', '.') }}</span>
                        </div>
                        <span class="text-[11px] text-slate-500">Bobot efektif PG: {{ number_format($scoreLimits['mc'], 0, ',', '.') }}%</span>
                    </div>
                @endif

                @if($scoreLimits['has_essay'])
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Kontribusi Esai</span>
                        <div class="text-xl font-extrabold text-slate-800 mt-1">
                            {{ $attempt->essay_score !== null ? number_format((float) $attempt->essay_score, 2, ',', '.') : '0' }} <span class="text-xs font-medium text-slate-500">/ {{ number_format($scoreLimits['essay'], 0, ',', '.') }}</span>
                        </div>
                        <span class="text-[11px] text-slate-500">Bobot efektif Esai: {{ number_format($scoreLimits['essay'], 0, ',', '.') }}%</span>
                    </div>
                @endif
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 flex justify-center">
            <a href="{{ route('siswa.dashboard') }}" class="btn btn-primary">
                &larr; Kembali ke Dashboard Ujian Siswa
            </a>
        </div>
    </div>
</div>
@endsection

