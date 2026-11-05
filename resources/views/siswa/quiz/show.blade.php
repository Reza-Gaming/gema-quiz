@extends('layouts.app', ['title' => 'Petunjuk Ujian - ' . $quiz->title])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('siswa.dashboard') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali ke Dashboard
        </a>
    </div>

    <!-- Instruction Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <div class="flex items-center space-x-2 mb-2">
            <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-slate-100 text-slate-700 font-mono">
                {{ $quiz->subject->code }} &bull; {{ $quiz->subject->name }}
            </span>
            <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                Kelas {{ $quiz->schoolClass->name }}
            </span>
        </div>

        <h1 class="text-2xl font-bold text-slate-800 leading-tight">
            {{ $quiz->title }}
        </h1>

        <p class="text-xs text-slate-500 mt-1">
            Pengampu: {{ $quiz->teacher->name }} &bull; SMKS GEMA BANGSA
        </p>

        <!-- Quiz Parameters -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 my-6 p-4 rounded-xl bg-slate-50 border border-slate-100 text-xs">
            <div>
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Durasi Ujian</span>
                <span class="font-extrabold text-slate-800 text-sm">{{ $quiz->duration_minutes }} Menit</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Jumlah Soal</span>
                <span class="font-extrabold text-slate-800 text-sm">{{ $quiz->questions()->count() }} Butir</span>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Bobot Nilai</span>
                <span class="font-bold text-slate-700">PG: {{ $quiz->weight_mc }}% | Esai: {{ $quiz->weight_essay }}%</span>
            </div>
        </div>

        <!-- Instructions from Teacher -->
        <div class="space-y-3 mb-6">
            <h3 class="font-bold text-slate-800 text-sm">Petunjuk & Peraturan Pengerjaan:</h3>
            <div class="text-sm text-slate-600 bg-emerald-50/50 p-4 rounded-xl border border-emerald-100 leading-relaxed">
                {!! nl2br(e($quiz->instructions ?: 'Bacalah setiap butir soal dengan teliti. Kerjakan soal dengan jujur dan mandiri.')) !!}
            </div>

            <ul class="list-disc list-inside text-xs text-slate-500 space-y-1.5 pl-1">
                <li>Urutan soal diacak otomatis menggunakan algoritma <strong>Fisher-Yates</strong> secara unik untuk Anda.</li>
                <li>Waktu pengerjaan akan mulai berjalan mundur segera setelah Anda menekan tombol di bawah.</li>
                <li>Jawaban Anda tersimpan otomatis di server per butir soal.</li>
                <li>Pastikan menekan tombol <strong>Kumpulkan Jawaban</strong> sebelum waktu habis.</li>
            </ul>
        </div>

        <!-- Action Button -->
        <form action="{{ route('siswa.quizzes.start', $quiz) }}" method="POST">
            @csrf
            <button type="submit" class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-md hover:shadow-lg transition text-sm flex items-center justify-center space-x-2">
                <span>Mulai Mengerjakan Ujian Sekarang</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </form>
    </div>
</div>
@endsection

