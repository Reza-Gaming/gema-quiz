@extends('layouts.app', ['title' => 'Dashboard Administrator'])

@section('content')
<div class="space-y-6">
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-[#17664e]">Dashboard admin</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#143e32] sm:text-[28px]">Pantau aktivitas belajar</h1>
            <p class="mt-1.5 text-xs text-slate-500">Kelola aktivitas belajar dan data sekolah dalam satu tempat.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary !rounded-lg !px-4 !py-2.5 !text-[11px]">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah pengguna
        </a>
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Total siswa</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ number_format($stats['total_siswa'], 0, ',', '.') }}</p>
            <p class="stat-card-sub !text-[10px]">Peserta didik terdaftar</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Guru aktif</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ number_format($stats['total_guru'], 0, ',', '.') }}</p>
            <p class="stat-card-sub !text-[10px]">Pengajar terdaftar</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Kuis diterbitkan</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ number_format($stats['total_quizzes'], 0, ',', '.') }}</p>
            <p class="stat-card-sub !text-[10px]">Paket evaluasi sekolah</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Aktivitas pengerjaan</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ number_format($stats['total_attempts'], 0, ',', '.') }}</p>
            <p class="stat-card-sub !text-[10px]">Attempt kuis tercatat</p>
        </div>
    </section>

    <section class="grid gap-4 xl:grid-cols-[1fr_290px]">
        <div class="card overflow-hidden !rounded-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4 sm:px-5">
                <div>
                    <h2 class="section-title !text-[15px]">Kuis terbaru</h2>
                    <p class="mt-1 text-[10px] text-slate-400">Aktivitas evaluasi yang dikelola oleh guru.</p>
                </div>
            </div>

            @if($recentQuizzes->isEmpty())
                <div class="empty-state"><p>Belum ada kuis yang dibuat.</p></div>
            @else
                <div class="table-scroll" role="region" aria-label="Daftar kuis terbaru, geser untuk melihat kolom lainnya" tabindex="0">
                    <table class="data-table min-w-[620px]">
                        <thead>
                            <tr><th>Nama kuis</th><th>Guru</th><th>Kelas</th><th>Peserta</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach($recentQuizzes as $quiz)
                                <tr>
                                    <td class="font-semibold text-slate-800">{{ $quiz->title }}</td>
                                    <td class="text-xs text-slate-500">{{ $quiz->teacher->name }}</td>
                                    <td class="text-xs text-slate-500">{{ $quiz->schoolClass->name }}</td>
                                    <td class="text-xs text-slate-600">{{ $quiz->attempts_count }}</td>
                                    <td>
                                        @if($quiz->status === 'published')
                                            <span class="badge {{ $quiz->isActive() ? 'badge-green' : 'badge-blue' }}">{{ $quiz->isActive() ? 'Berlangsung' : 'Terjadwal' }}</span>
                                        @elseif($quiz->status === 'closed')
                                            <span class="badge badge-slate">Selesai</span>
                                        @else
                                            <span class="badge badge-amber">Draf</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <aside class="hero-banner !rounded-xl !border-0 !p-5">
            <p class="text-[9px] font-bold uppercase tracking-[0.12em] text-lime-200">Kelola sekolah lebih mudah</p>
            <h2 class="mt-3 text-lg font-bold leading-snug">Semua kebutuhan akademik, tanpa berpindah tempat.</h2>
            <p class="mt-2 text-[10px] leading-5 text-emerald-50/75">Atur pengguna dan kelas sekolah dengan cepat.</p>
            <div class="mt-5 space-y-2">
                <a href="{{ route('admin.users.index') }}" class="block rounded-lg bg-white/10 px-3 py-2 text-[10px] font-semibold transition hover:bg-white/15">Kelola pengguna →</a>
                <a href="{{ route('admin.classes.index') }}" class="block rounded-lg bg-white/10 px-3 py-2 text-[10px] font-semibold transition hover:bg-white/15">Atur kelas & jurusan →</a>
                <a href="{{ route('admin.subjects.index') }}" class="block rounded-lg bg-white/10 px-3 py-2 text-[10px] font-semibold transition hover:bg-white/15">Kelola mata pelajaran →</a>
            </div>
        </aside>
    </section>
</div>
@endsection
