@extends('layouts.app', ['title' => 'Petunjuk Ujian - ' . $quiz->title])

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <a href="{{ route('siswa.dashboard') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 transition hover:text-slate-800">
        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke dashboard
    </a>

    <div class="card p-6 sm:p-8">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <span class="rounded-md bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-bold text-slate-700">
                {{ $quiz->subject->code }} &bull; {{ $quiz->subject->name }}
            </span>
            <span class="rounded-md border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-bold text-brand-800">
                Kelas {{ $quiz->schoolClass->name }}
            </span>
        </div>

        <h1 class="text-2xl font-extrabold leading-tight tracking-tight text-slate-900">
            {{ $quiz->title }}
        </h1>
        <p class="mt-1 text-xs text-slate-500">
            Pengampu: {{ $quiz->teacher->name }} &bull; SMKS GEMA BANGSA
        </p>

        <div class="my-6 grid grid-cols-2 gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-4 text-xs sm:grid-cols-3">
            <div>
                <span class="block text-[10px] font-semibold uppercase text-slate-400">Durasi ujian</span>
                <span class="text-sm font-extrabold text-slate-800">{{ $quiz->duration_minutes }} menit</span>
            </div>
            <div>
                <span class="block text-[10px] font-semibold uppercase text-slate-400">Jumlah soal</span>
                <span class="text-sm font-extrabold text-slate-800">{{ $quiz->questions()->count() }} butir</span>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <span class="block text-[10px] font-semibold uppercase text-slate-400">Bobot nilai</span>
                <span class="font-bold text-slate-700">PG: {{ $quiz->weight_mc }}% | Esai: {{ $quiz->weight_essay }}%</span>
            </div>
        </div>

        <div class="mb-6 space-y-3">
            <h3 class="text-sm font-bold text-slate-800">Petunjuk & peraturan pengerjaan</h3>
            <div class="rounded-xl border border-brand-100 bg-brand-50/60 p-4 text-sm leading-relaxed text-slate-600">
                {!! nl2br(e($quiz->instructions ?: 'Bacalah setiap butir soal dengan teliti. Kerjakan soal dengan jujur dan mandiri.')) !!}
            </div>

            <ul class="space-y-1.5 pl-1 text-xs leading-relaxed text-slate-500">
                <li>Urutan soal diacak otomatis secara unik untuk Anda.</li>
                <li>Waktu mulai berjalan mundur segera setelah tombol di bawah ditekan.</li>
                <li>Jawaban tersimpan otomatis di server per butir soal.</li>
                <li>Pastikan menekan tombol <strong>Kumpulkan Jawaban</strong> sebelum waktu habis.</li>
            </ul>
        </div>

        <form action="{{ route('siswa.quizzes.start', $quiz) }}" method="POST">
            @csrf
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-3.5 text-sm font-bold text-white shadow-md transition hover:bg-brand-800">
                <span>Mulai mengerjakan ujian sekarang</span>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </form>
    </div>
</div>
@endsection
