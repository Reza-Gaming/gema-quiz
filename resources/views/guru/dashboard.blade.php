@extends('layouts.app', ['title' => 'Dashboard Guru'])

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Selamat Datang, {{ Auth::user()->name }}</h1>
            <p class="text-slate-500 text-sm mt-0.5">Kelola paket kuis, bank soal, pantau progres pengerjaan siswa, dan periksa lembar esai.</p>
        </div>
        <a href="{{ route('guru.quizzes.create') }}" class="inline-flex items-center space-x-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Buat Kuis Baru</span>
        </a>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Kuis Saya</div>
            <div class="text-3xl font-extrabold text-slate-800 mt-2">{{ $stats['total_quizzes'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Paket soal evaluasi</div>
        </div>
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Kuis Aktif / Terbit</div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['active_quizzes'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Dapat diakses siswa</div>
        </div>
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Perlu Penilaian Esai</div>
            <div class="text-3xl font-extrabold text-amber-500 mt-2">{{ $stats['pending_gradings'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Menunggu koreksi guru</div>
        </div>
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Attempt Selesai</div>
            <div class="text-3xl font-extrabold text-blue-600 mt-2">{{ $stats['completed_attempts'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Nilai akhir keluar</div>
        </div>
    </div>

    <!-- Pending Grading Attention -->
    @if($pendingGradingAttempts->isNotEmpty())
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center space-x-2">
                <span class="flex h-3 w-3 relative">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500"></span>
                </span>
                <h3 class="font-bold text-amber-900 text-sm">Ada {{ $stats['pending_gradings'] }} Jawaban Esai Menunggu Penilaian Anda</h3>
            </div>
        </div>
        <div class="space-y-2">
            @foreach($pendingGradingAttempts as $att)
            <div class="bg-white p-3 rounded-xl border border-amber-200/80 flex items-center justify-between text-xs">
                <div>
                    <span class="font-bold text-slate-800">{{ $att->student->name }}</span>
                    <span class="text-slate-400 mx-1">&bull;</span>
                    <span class="text-slate-600 font-medium">{{ $att->quiz->title }}</span>
                    <span class="text-slate-400 mx-1">&bull;</span>
                    <span class="text-slate-500">Dikirim: {{ $att->submitted_at?->format('d/m/Y H:i') ?? '-' }}</span>
                </div>
                <a href="{{ route('guru.attempts.grade', $att) }}" class="px-3 py-1 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-lg transition shadow-sm">
                    Koreksi Esai &rarr;
                </a>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Quiz List Overview -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-slate-800">Daftar Kuis yang Dikelola</h2>
            <a href="{{ route('guru.quizzes.index') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800">
                Lihat Semua &rarr;
            </a>
        </div>

        @if($quizzes->isEmpty())
            <div class="text-center py-10 text-slate-400 text-sm">
                Anda belum membuat kuis. Klik "Buat Kuis Baru" untuk memulai.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                            <th class="py-3 px-2">Judul Kuis</th>
                            <th class="py-3 px-2">Mapel & Kelas</th>
                            <th class="py-3 px-2">Soal (PG / Esai)</th>
                            <th class="py-3 px-2">Peserta</th>
                            <th class="py-3 px-2">Status</th>
                            <th class="py-3 px-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($quizzes->take(5) as $q)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-2 font-semibold text-slate-800">{{ $q->title }}</td>
                            <td class="py-3 px-2 text-xs">
                                <span class="font-bold text-emerald-700">{{ $q->subject->code }}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-600">{{ $q->schoolClass->name }}</span>
                            </td>
                            <td class="py-3 px-2 text-xs text-slate-600">
                                {{ $q->questions_count }} butir (Bobot: {{ $q->weight_mc }}% PG / {{ $q->weight_essay }}% Esai)
                            </td>
                            <td class="py-3 px-2 text-xs">
                                <span class="font-bold text-slate-700">{{ $q->attempts_count }}</span> siswa
                            </td>
                            <td class="py-3 px-2">
                                @if($q->status === 'published')
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Terbit</span>
                                @elseif($q->status === 'closed')
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Ditutup</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">Draf</span>
                                @endif
                            </td>
                            <td class="py-3 px-2 text-right space-x-2 text-xs">
                                <a href="{{ route('guru.quizzes.show', $q) }}" class="font-semibold text-emerald-600 hover:text-emerald-800">Detail & Soal</a>
                                <a href="{{ route('guru.quizzes.recap', $q) }}" class="font-semibold text-blue-600 hover:text-blue-800">Rekap Nilai</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

