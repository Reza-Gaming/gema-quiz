@extends('layouts.app', ['title' => 'Kelola Kuis'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Daftar Paket Kuis</h1>
            <p class="text-slate-500 text-sm">Kelola ujian online, bank butir soal, dan jadwal pelaksanaan evaluasi.</p>
        </div>
        <a href="{{ route('guru.quizzes.create') }}" class="inline-flex items-center space-x-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Buat Kuis Baru</span>
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($quizzes as $quiz)
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 flex flex-col justify-between hover:shadow-md transition">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-2">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">
                            {{ $quiz->subject->code }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            {{ $quiz->schoolClass->name }}
                        </span>
                    </div>

                    @if($quiz->status === 'published')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Terbit</span>
                    @elseif($quiz->status === 'closed')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Ditutup</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">Draf</span>
                    @endif
                </div>

                <h3 class="text-lg font-bold text-slate-800">
                    <a href="{{ route('guru.quizzes.show', $quiz) }}" class="hover:text-emerald-700 transition">
                        {{ $quiz->title }}
                    </a>
                </h3>

                <p class="text-xs text-slate-500 mt-2 line-clamp-2">
                    {{ $quiz->instructions ?: 'Tidak ada instruksi khusus.' }}
                </p>

                <div class="grid grid-cols-2 gap-2 mt-4 text-xs bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-bold">Durasi Ujian</span>
                        <span class="font-bold text-slate-700">{{ $quiz->duration_minutes }} Menit</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-bold">Bobot Penilaian</span>
                        <span class="font-bold text-slate-700">PG: {{ $quiz->weight_mc }}% | Esai: {{ $quiz->weight_essay }}%</span>
                    </div>
                    <div class="col-span-2 mt-1">
                        <span class="text-slate-400 block text-[10px] uppercase font-bold">Jadwal Akses</span>
                        <span class="font-semibold text-slate-600">
                            {{ $quiz->start_time->format('d/m/Y H:i') }} &mdash; {{ $quiz->end_time->format('d/m/Y H:i') }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                <div class="flex items-center space-x-3">
                    <a href="{{ route('guru.quizzes.show', $quiz) }}" class="font-bold text-emerald-600 hover:text-emerald-800">
                        {{ $quiz->questions_count }} Soal &rarr;
                    </a>
                    <a href="{{ route('guru.quizzes.attempts.index', $quiz) }}" class="font-bold text-slate-600 hover:text-slate-800">
                        {{ $quiz->attempts_count }} Peserta
                    </a>
                </div>

                <div class="flex items-center space-x-2">
                    <a href="{{ route('guru.quizzes.recap', $quiz) }}" class="font-semibold text-blue-600 hover:text-blue-800">
                        Rekap
                    </a>
                    <a href="{{ route('guru.quizzes.edit', $quiz) }}" class="font-semibold text-slate-500 hover:text-slate-800">
                        Edit
                    </a>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-2 text-center py-12 bg-white rounded-2xl border border-slate-200 text-slate-400 text-sm">
            Belum ada paket kuis yang dibuat. Silakan klik tombol "Buat Kuis Baru" di atas.
        </div>
        @endforelse
    </div>

    @if($quizzes->hasPages())
    <div class="p-4 bg-white rounded-2xl border border-slate-200">
        {{ $quizzes->links() }}
    </div>
    @endif
</div>
@endsection

