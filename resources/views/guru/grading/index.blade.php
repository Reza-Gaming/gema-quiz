@extends('layouts.app', ['title' => 'Peserta Kuis - ' . $quiz->title])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('guru.quizzes.show', $quiz) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Kembali ke Detail Kuis</a>
            </div>
            <h1 class="text-2xl font-bold text-slate-800 mt-1">Daftar Pengerjaan Peserta</h1>
            <p class="text-slate-500 text-sm">Kuis: {{ $quiz->title }} &bull; Kelas {{ $quiz->schoolClass->name }}</p>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('guru.quizzes.live', $quiz) }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition animate-pulse">
                <span class="w-2 h-2 rounded-full bg-white"></span>
                <span>Live Monitoring Fullscreen</span>
            </a>
            <a href="{{ route('guru.quizzes.recap', $quiz) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                Lihat Rekap Kelas
            </a>
        </div>
    </div>

    <!-- Attempts Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4">Nama Siswa</th>
                        <th class="py-3.5 px-4">Mulai / Selesai</th>
                        <th class="py-3.5 px-4">Status Layar Penuh</th>
                        <th class="py-3.5 px-4">Pelanggaran</th>
                        <th class="py-3.5 px-4">Poin PG</th>
                        <th class="py-3.5 px-4">Poin Esai</th>
                        <th class="py-3.5 px-4">Nilai Akhir</th>
                        <th class="py-3.5 px-4">Status Ujian</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attempts as $att)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 font-semibold text-slate-800">
                            {{ $att->student->name }}
                            <div class="text-xs font-normal text-slate-400 font-mono">{{ $att->student->username }}</div>
                        </td>
                        <td class="py-3.5 px-4 text-xs text-slate-600">
                            <div>{{ $att->started_at->format('d/m/Y H:i') }}</div>
                            <div class="text-[11px] text-slate-400">
                                {{ $att->submitted_at ? $att->submitted_at->format('d/m/Y H:i') : '(Sedang berjalan)' }}
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($att->status === 'in_progress')
                                @if($att->is_in_fullscreen)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Layar Penuh
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-black bg-rose-100 text-rose-800 animate-pulse">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600 mr-1.5"></span> Keluar Fullscreen!
                                    </span>
                                @endif
                            @else
                                <span class="text-xs text-slate-400">Selesai</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-xs font-bold">
                            @if($att->violation_count > 0)
                                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-extrabold">
                                    {{ $att->violation_count }}x Keluar
                                </span>
                            @else
                                <span class="text-slate-400 font-normal">0 (Tertib)</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-xs font-bold text-slate-700">
                            {{ $att->mc_score !== null ? $att->mc_score . ' / ' . $quiz->weight_mc : '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-xs font-bold text-slate-700">
                            {{ $att->essay_score !== null ? $att->essay_score . ' / ' . $quiz->weight_essay : '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-sm font-extrabold">
                            @if($att->final_score !== null)
                                <span class="text-emerald-700">{{ $att->final_score }}</span>
                            @else
                                <span class="text-slate-300 font-normal">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($att->status === 'in_progress')
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-blue-100 text-blue-800">Sedang Mengerjakan</span>
                            @elseif($att->status === 'grading_pending')
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-amber-100 text-amber-800">Menunggu Penilaian Guru</span>
                            @elseif($att->status === 'completed')
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-100 text-emerald-800">Selesai</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700">{{ $att->status }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            @if($quiz->weight_essay > 0 && in_array($att->status, ['submitted', 'grading_pending', 'completed'], true))
                                <a href="{{ route('guru.attempts.grade', $att) }}" class="inline-flex items-center px-3 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg text-xs font-bold transition">
                                    {{ $att->status === 'completed' ? 'Ubah Nilai Esai' : 'Periksa Esai' }}
                                </a>
                            @else
                                <span class="text-xs text-slate-300">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-10 text-slate-400 text-sm">
                            Belum ada siswa yang memulai kuis ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attempts->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $attempts->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
