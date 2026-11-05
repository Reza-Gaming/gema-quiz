@extends('layouts.app', ['title' => 'Dashboard Siswa'])

@section('content')
<div class="space-y-6">
    <!-- Student Header Profile -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-blue-100 text-blue-800">Siswa Aktif</span>
                @foreach($student->classes as $c)
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-100 text-emerald-800">Kelas {{ $c->name }}</span>
                @endforeach
            </div>
            <h1 class="text-2xl font-bold text-slate-800 mt-2">Halo, {{ $student->name }}</h1>
            <p class="text-slate-500 text-xs mt-0.5">NIS: <span class="font-mono font-semibold text-slate-700">{{ $student->username }}</span> &bull; SMKS GEMA BANGSA</p>
        </div>
        <div class="text-right hidden sm:block">
            <span class="text-xs text-slate-400 block font-semibold uppercase">Tahun Pembelajaran</span>
            <span class="text-sm font-bold text-slate-700">2026 / 2027</span>
        </div>
    </div>

    <!-- Available Quizzes Section -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-slate-800 flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Kuis Tersedia untuk Kelas Anda</span>
            </h2>
            <span class="text-xs text-slate-500 font-medium">{{ $availableQuizzes->count() }} Kuis</span>
        </div>

        @if($availableQuizzes->isEmpty())
            <div class="bg-white rounded-2xl p-8 text-center border border-slate-200 text-slate-400 text-sm">
                Tidak ada kuis yang sedang aktif saat ini untuk kelas Anda.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($availableQuizzes as $q)
                @php
                    $isAttempted = in_array($q->id, $attemptedQuizIds, true);
                    $myAttempt = $myAttempts->firstWhere('quiz_id', $q->id);
                @endphp
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 font-mono">
                                {{ $q->subject->code }}
                            </span>
                            <span class="text-[11px] font-semibold text-slate-400">
                                {{ $q->questions_count }} Soal
                            </span>
                        </div>

                        <h3 class="font-bold text-slate-800 text-base leading-snug">
                            {{ $q->title }}
                        </h3>

                        <p class="text-xs text-slate-500 mt-1">
                            Guru: {{ $q->teacher->name }}
                        </p>

                        <div class="mt-4 pt-3 border-t border-slate-100 space-y-1 text-xs text-slate-600">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Durasi:</span>
                                <span class="font-bold text-slate-700">{{ $q->duration_minutes }} Menit</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Batas Waktu:</span>
                                <span class="font-semibold text-slate-700">{{ $q->end_time->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 pt-3 border-t border-slate-100">
                        @if($isAttempted && $myAttempt)
                            @if($myAttempt->isSubmitted())
                                <a href="{{ route('siswa.attempts.result', $myAttempt) }}" class="block w-full py-2 px-3 text-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                                    Lihat Hasil Ujian &rarr;
                                </a>
                            @else
                                <a href="{{ route('siswa.attempts.take', $myAttempt) }}" class="block w-full py-2 px-3 text-center bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold shadow-sm transition">
                                    Lanjutkan Pengerjaan &rarr;
                                </a>
                            @endif
                        @else
                            <a href="{{ route('siswa.quizzes.show', $q) }}" class="block w-full py-2.5 px-3 text-center bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                                Mulai Kerjakan Kuis &rarr;
                            </a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Upcoming Quizzes Section (if any) -->
    @if($upcomingQuizzes->isNotEmpty())
    <div class="space-y-3 pt-4">
        <h2 class="text-lg font-bold text-slate-800 flex items-center space-x-2">
            <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Kuis Mendatang</span>
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($upcomingQuizzes as $uq)
            <div class="bg-white p-4 rounded-2xl border border-slate-200 text-xs">
                <span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-slate-700 font-mono">{{ $uq->subject->code }}</span>
                <h4 class="font-bold text-slate-800 mt-2 text-sm">{{ $uq->title }}</h4>
                <p class="text-slate-500 mt-1">Mulai: <span class="font-semibold text-slate-700">{{ $uq->start_time->format('d/m/Y H:i') }}</span></p>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- History / Completed Attempts Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-800 mb-4">Riwayat Evaluasi & Nilai Saya</h2>

        @if($myAttempts->isEmpty())
            <div class="text-center py-8 text-slate-400 text-sm">
                Anda belum pernah mengerjakan kuis.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs font-bold text-slate-500 uppercase">
                            <th class="py-3 px-3">Kuis</th>
                            <th class="py-3 px-3">Mapel</th>
                            <th class="py-3 px-3">Waktu Pengerjaan</th>
                            <th class="py-3 px-3">Status Penilaian</th>
                            <th class="py-3 px-3 text-right">Nilai Akhir</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($myAttempts as $att)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3 px-3 font-semibold text-slate-800">{{ $att->quiz->title }}</td>
                            <td class="py-3 px-3 text-xs font-bold text-emerald-700">{{ $att->quiz->subject->code }}</td>
                            <td class="py-3 px-3 text-xs text-slate-500">{{ $att->started_at->format('d/m/Y H:i') }}</td>
                            <td class="py-3 px-3">
                                @if($att->status === 'grading_pending')
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Menunggu Penilaian Guru</span>
                                @elseif($att->status === 'completed')
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Selesai Dinilai</span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">Sedang Dikerjakan</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right text-sm font-extrabold">
                                @if($att->final_score !== null)
                                    <span class="text-emerald-700 text-base">{{ $att->final_score }}</span>
                                @elseif($att->status === 'grading_pending')
                                    <span class="text-xs text-amber-600 font-semibold italic">Dalam Proses</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                <a href="{{ route('siswa.attempts.result', $att) }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-800">
                                    Lihat Detail &rarr;
                                </a>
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

