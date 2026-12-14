@extends('layouts.app', ['title' => 'Peserta Kuis - ' . $quiz->title])

@section('content')
<div class="space-y-5">

    <div class="page-header">
        <div>
            <a href="{{ route('guru.quizzes.show', $quiz) }}" class="mb-1 flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Kembali ke Detail Kuis
            </a>
            <h1 class="page-header-title">Daftar Pengerjaan Peserta</h1>
            <p class="page-header-desc">{{ $quiz->title }} &bull; Kelas {{ $quiz->schoolClass->name }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('guru.quizzes.live', $quiz) }}"
               class="btn btn-primary">
                <span class="h-2 w-2 rounded-full bg-white"></span>
                Live Monitoring
            </a>
            <a href="{{ route('guru.quizzes.recap', $quiz) }}" class="btn btn-secondary text-xs">Rekap Kelas</a>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="table-scroll" role="region" aria-label="Daftar pengerjaan peserta, geser untuk melihat kolom lainnya" tabindex="0">
            <table class="data-table min-w-[1000px]">
                <thead>
                    <tr>
                        <th>Nama Siswa</th>
                        <th>Mulai / Selesai</th>
                        <th>Status Pengawasan</th>
                        <th>Pelanggaran</th>
                        <th>Poin PG</th>
                        <th>Poin Esai</th>
                        <th>Nilai Akhir</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attempts as $att)
                    <tr class="@include('partials.remedial-row-class', ['attempt' => $att])">
                        <td>
                            <p class="font-semibold text-slate-800">{{ $att->student->name }}</p>
                            <p class="font-mono text-xs text-slate-400">{{ $att->student->username }}</p>
                            @if($att->isRemedial())
                                <span class="mt-1 inline-block">
                                    @include('partials.remedial-attempt-badge', ['attempt' => $att])
                                </span>
                            @endif
                        </td>
                        <td class="text-xs text-slate-600">
                            <p>{{ $att->started_at->format('d/m/Y H:i') }}</p>
                            <p class="text-slate-400">{{ $att->submitted_at ? $att->submitted_at->format('d/m/Y H:i') : 'Sedang berjalan' }}</p>
                        </td>
                        <td>
                            @if(! $quiz->require_fullscreen)
                                <span class="badge badge-slate">Open Book · Tidak dipantau</span>
                            @elseif($att->status === 'in_progress')
                                @if($att->is_in_fullscreen)
                                    <span class="badge badge-green">Layar Penuh</span>
                                @else
                                    <span class="badge badge-red animate-pulse">Keluar!</span>
                                @endif
                            @else
                                <span class="text-xs text-slate-400">Selesai</span>
                            @endif
                        </td>
                        <td>
                            @if(! $quiz->require_fullscreen)
                                <span class="text-xs text-slate-300">—</span>
                            @elseif($att->violation_count > 0)
                                <span class="badge badge-red">{{ $att->violation_count }}x</span>
                            @else
                                <span class="text-xs text-slate-400">0</span>
                            @endif
                        </td>
                        <td class="text-xs font-semibold text-slate-700">
                            {{ $att->mc_score !== null ? $att->mc_score . ' / ' . $quiz->weight_mc : '—' }}
                        </td>
                        <td class="text-xs font-semibold text-slate-700">
                            {{ $att->essay_score !== null ? $att->essay_score . ' / ' . $quiz->weight_essay : '—' }}
                        </td>
                        <td>
                            @if($att->final_score !== null)
                                <span class="text-base font-extrabold text-brand-700">{{ $att->final_score }}</span>
                            @else
                                <span class="text-slate-300">—</span>
                            @endif
                        </td>
                        <td>
                            @if($att->status === 'in_progress')
                                <span class="badge badge-blue">Mengerjakan</span>
                            @elseif($att->status === 'grading_pending')
                                <span class="badge badge-amber">Menunggu Guru</span>
                            @elseif($att->status === 'completed')
                                <span class="badge badge-green">Selesai</span>
                            @else
                                <span class="badge badge-slate">{{ $att->status }}</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($att->status === 'completed')
                                    <a href="{{ route('guru.attempts.scores.edit', $att) }}"
                                       class="btn btn-primary text-xs px-2.5 py-1 whitespace-nowrap">
                                        Ubah Nilai PG &amp; Esai
                                    </a>
                                @elseif($quiz->weight_essay > 0 && in_array($att->status, ['submitted', 'grading_pending'], true))
                                    <a href="{{ route('guru.attempts.grade', $att) }}"
                                       class="btn btn-secondary text-xs px-2.5 py-1">
                                        Koreksi Esai
                                    </a>
                                @endif
                                @if(in_array($att->status, ['submitted', 'grading_pending', 'completed'], true))
                                    <form action="{{ route('guru.attempts.reset', $att) }}" method="POST"
                                          data-confirm="Reset attempt siswa ini? Jawaban dan nilai akan dihapus permanen.">
                                        @csrf
                                        <button type="submit" class="btn text-xs px-2.5 py-1 btn-danger">Ulangi</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">Belum ada siswa yang memulai kuis ini.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($attempts->hasPages())
        <div class="border-t border-slate-100 px-5 py-3">
            {{ $attempts->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
