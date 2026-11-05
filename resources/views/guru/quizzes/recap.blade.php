@extends('layouts.app', ['title' => 'Rekapitulasi Nilai - ' . $quiz->title])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('guru.quizzes.show', $quiz) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Kembali ke Detail Kuis</a>
            </div>
            <h1 class="text-2xl font-bold text-slate-800 mt-1">Rekapitulasi Nilai Kuis</h1>
            <p class="text-slate-500 text-sm">
                {{ $quiz->title }} &bull; Mata Pelajaran: {{ $quiz->subject->name }} &bull; Kelas: {{ $quiz->schoolClass->name }}
            </p>
        </div>
        <div class="flex items-center space-x-2">
            <button type="button" onclick="window.print()" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold shadow-sm transition">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Siswa Kelas</span>
            <div class="text-2xl font-extrabold text-slate-800 mt-1">{{ $students->count() }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Sudah Mengerjakan</span>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $attempts->count() }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Rata-Rata Nilai</span>
            <div class="text-2xl font-extrabold text-blue-600 mt-1">{{ $averageFinal !== null ? number_format($averageFinal, 2) : '-' }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Nilai Tertinggi / Terendah</span>
            <div class="text-2xl font-extrabold text-purple-600 mt-1">
                {{ $maxFinal !== null ? $maxFinal : '-' }} / {{ $minFinal !== null ? $minFinal : '-' }}
            </div>
        </div>
    </div>

    <!-- Recap Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-4">No</th>
                        <th class="py-3 px-4">NIS / Username</th>
                        <th class="py-3 px-4">Nama Siswa</th>
                        <th class="py-3 px-4">Status Pengerjaan</th>
                        <th class="py-3 px-4">Kontribusi PG ({{ $quiz->weight_mc }}%)</th>
                        <th class="py-3 px-4">Kontribusi Esai ({{ $quiz->weight_essay }}%)</th>
                        <th class="py-3 px-4">Nilai Akhir (100)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $idx => $s)
                    @php
                        $att = $attempts->get($s->id);
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 text-xs text-slate-400">{{ $idx + 1 }}</td>
                        <td class="py-3.5 px-4 font-mono text-xs text-slate-600">{{ $s->username }}</td>
                        <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $s->name }}</td>
                        <td class="py-3.5 px-4">
                            @if(!$att)
                                <span class="px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-500">Belum Mengerjakan</span>
                            @elseif($att->status === 'in_progress')
                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">Sedang Mengerjakan</span>
                            @elseif($att->status === 'grading_pending')
                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-800">Menunggu Penilaian Esai</span>
                            @elseif($att->status === 'completed')
                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 text-emerald-800">Selesai</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-xs font-bold text-slate-700">
                            {{ $att && $att->mc_score !== null ? $att->mc_score : '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-xs font-bold text-slate-700">
                            {{ $att && $att->essay_score !== null ? $att->essay_score : '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-sm font-extrabold">
                            @if($att && $att->final_score !== null)
                                <span class="text-emerald-700">{{ $att->final_score }}</span>
                            @elseif($att && $att->status === 'grading_pending')
                                <span class="text-amber-600 text-xs font-semibold">Menunggu Guru</span>
                            @else
                                <span class="text-slate-300 font-normal">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-10 text-slate-400 text-sm">
                            Tidak ada siswa di kelas sasaran ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

