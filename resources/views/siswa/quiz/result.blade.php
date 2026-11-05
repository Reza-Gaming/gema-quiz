@extends('layouts.app', ['title' => 'Hasil Evaluasi - ' . $attempt->quiz->title])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <!-- Success Confirmation Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 text-center space-y-3">
        <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto shadow-sm">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1 class="text-2xl font-bold text-slate-800">Ujian Telah Berhasil Dikumpulkan</h1>
        <p class="text-xs text-slate-500 max-w-md mx-auto">
            Terima kasih telah mengerjakan evaluasi ini dengan mandiri dan jujur. Jawaban Anda telah tersimpan di server.
        </p>
    </div>

    <!-- Quiz Details & Score Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">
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
        @if($attempt->status === 'grading_pending')
            <!-- Kondisi: Ada esai yang belum selesai dinilai oleh guru -->
            <div class="p-6 rounded-2xl bg-amber-50 border border-amber-200 text-center space-y-3">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Menunggu Penilaian Guru</span>
                </div>
                <h3 class="text-lg font-bold text-amber-900">Penilaian Lembar Esai Sedang Berlangsung</h3>
                <p class="text-xs text-amber-800/80 max-w-md mx-auto leading-relaxed">
                    Kuis ini memiliki komponen butir soal esai (Bobot: {{ $attempt->quiz->weight_essay }}%). Sesuai aturan PRD SMKS GEMA BANGSA, nilai akhir akan dipublikasikan setelah guru selesai mengoreksi seluruh jawaban esai Anda.
                </p>
            </div>
        @else
            <!-- Kondisi: Penilaian Lengkap (Completed) -->
            <div class="p-6 rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-white text-center shadow-lg space-y-2">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-100 block">Nilai Akhir Ujian</span>
                <div class="text-5xl font-black tracking-tight">{{ $attempt->final_score }}</div>
                <span class="text-xs text-emerald-100 block">Skala 0 - 100</span>
            </div>

            <!-- Breakdown Skor PG & Esai Sesuai Formula PRD 6.4 -->
            <div class="grid grid-cols-2 gap-4">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Kontribusi Pilihan Ganda</span>
                    <div class="text-xl font-extrabold text-slate-800 mt-1">
                        {{ $attempt->mc_score ?? 0 }} <span class="text-xs font-medium text-slate-500">/ {{ $attempt->quiz->weight_mc }}</span>
                    </div>
                    <span class="text-[11px] text-slate-500">Bobot PG: {{ $attempt->quiz->weight_mc }}%</span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Kontribusi Esai</span>
                    <div class="text-xl font-extrabold text-slate-800 mt-1">
                        {{ $attempt->essay_score ?? 0 }} <span class="text-xs font-medium text-slate-500">/ {{ $attempt->quiz->weight_essay }}</span>
                    </div>
                    <span class="text-[11px] text-slate-500">Bobot Esai: {{ $attempt->quiz->weight_essay }}%</span>
                </div>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 flex justify-center">
            <a href="{{ route('siswa.dashboard') }}" class="px-6 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold shadow-sm transition">
                &larr; Kembali ke Dashboard Ujian Siswa
            </a>
        </div>
    </div>
</div>
@endsection

