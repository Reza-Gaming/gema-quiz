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
                        <th class="py-3.5 px-4">Mulai</th>
                        <th class="py-3.5 px-4">Selesai</th>
                        <th class="py-3.5 px-4">Poin PG</th>
                        <th class="py-3.5 px-4">Poin Esai</th>
                        <th class="py-3.5 px-4">Nilai Akhir</th>
                        <th class="py-3.5 px-4">Status</th>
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
                            {{ $att->started_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="py-3.5 px-4 text-xs text-slate-600">
                            {{ $att->submitted_at ? $att->submitted_at->format('d/m/Y H:i') : '-' }}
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
                        <td colspan="8" class="text-center py-10 text-slate-400 text-sm">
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
