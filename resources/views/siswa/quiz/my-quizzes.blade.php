@extends('layouts.app', ['title' => 'Kuis Saya'])

@section('content')
@php
    $tabs = [
        'available'   => ['label' => 'Tersedia', 'count' => $counts['available'] ?? 0],
        'in_progress' => ['label' => 'Sedang dikerjakan', 'count' => $counts['in_progress'] ?? 0],
        'upcoming'    => ['label' => 'Mendatang', 'count' => $counts['upcoming'] ?? 0],
        'completed'   => ['label' => 'Selesai', 'count' => $counts['completed'] ?? 0],
        'history'     => ['label' => 'Pernah dikerjakan', 'count' => $counts['history'] ?? 0],
    ];
    $emptyMessages = [
        'available'   => 'Tidak ada kuis yang sedang tersedia untuk kelas Anda.',
        'in_progress' => 'Tidak ada kuis yang sedang Anda kerjakan.',
        'upcoming'    => 'Belum ada kuis yang dijadwalkan.',
        'completed'   => 'Anda belum menyelesaikan kuis apa pun.',
        'history'     => 'Belum ada kuis yang pernah Anda kerjakan pada periode ini.',
    ];
    $statusLabels = [
        'completed'       => ['label' => 'Selesai', 'class' => 'badge-green'],
        'grading_pending' => ['label' => 'Menunggu penilaian', 'class' => 'badge-amber'],
        'submitted'       => ['label' => 'Sudah dikumpulkan', 'class' => 'badge-blue'],
        'in_progress'     => ['label' => 'Sedang dikerjakan', 'class' => 'badge-blue'],
    ];
    $filterQuery = array_filter([
        'search' => $search ?: null,
        'subject' => $subjectId ?: null,
        'sort' => $sort !== 'deadline' ? $sort : null,
        'semester_id' => $historySemesterId ?: null,
    ]);
    if ($wantsAllPeriods) {
        $filterQuery['semester_id'] = '';
    }
    $hasFilter = $filterQuery !== [];
    $activeLabel = $tabs[$activeTab]['label'] ?? 'Kuis';
    $recentAttempts = $historyAttempts->getCollection()->take(5);
@endphp

<div class="space-y-5">

    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang siswa</p>
            <h1 class="page-header-title">Kuis Saya</h1>
            <p class="page-header-desc">Lihat kuis yang tersedia dan riwayat pengerjaan Anda. Gunakan periode untuk mencari kuis dari tahun ajaran tertentu.</p>
        </div>
        <a href="{{ route('siswa.schedule.index') }}" class="btn btn-secondary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 3v4M8 3v4M3 10h18"/></svg>
            Lihat jadwal
        </a>
    </div>

    {{-- Ringkasan tab --}}
    <div class="quiz-summary-grid">
        @foreach($tabs as $key => $tab)
            <a href="{{ route('siswa.quizzes.index', array_merge(['tab' => $key], $filterQuery)) }}"
               class="quiz-summary-card {{ $activeTab === $key ? 'is-active' : '' }}"
               @if($activeTab === $key) aria-current="page" @endif>
                <span class="quiz-summary-icon" aria-hidden="true">
                    @switch($key)
                        @case('available')
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2-13H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V5a2 2 0 00-2-2z"/></svg>
                            @break
                        @case('in_progress')
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path stroke-linecap="round" d="M12 8v4l2.5 2"/></svg>
                            @break
                        @case('upcoming')
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/></svg>
                            @break
                        @case('completed')
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.5 2.5 4.5-5"/></svg>
                            @break
                        @default
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/></svg>
                    @endswitch
                </span>
                <span class="quiz-summary-copy">
                    <span class="quiz-summary-label">{{ $tab['label'] }}</span>
                    <span class="quiz-summary-value">{{ $tab['count'] }}</span>
                </span>
                <span class="quiz-summary-flag" aria-hidden="true"></span>
            </a>
        @endforeach
    </div>

    {{-- Filter --}}
    <form action="{{ route('siswa.quizzes.index') }}" method="GET" class="card quiz-filter">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        <div class="quiz-filter-head">
            <div>
                <h2 class="quiz-filter-title">Filter kuis</h2>
                <p class="quiz-filter-desc">Default menggunakan periode berjalan. Pilih “Semua periode” untuk melihat seluruh data.</p>
            </div>
            <span class="quiz-filter-count">{{ $activeLabel }}</span>
        </div>

        <div class="quiz-filter-grid">
            <div>
                <label for="semester_id" class="form-label">Periode</label>
                <select id="semester_id" name="semester_id" class="form-select">
                    <option value="">Semua periode</option>
                    @foreach($semesterOptions as $semesterOption)
                        <option value="{{ $semesterOption->id }}" @selected((string) $historySemesterId === (string) $semesterOption->id)>
                            {{ $semesterOption->academicYear->name }} • {{ $semesterOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="search" class="form-label">Cari kuis</label>
                <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Cari judul kuis…" class="form-input">
            </div>
            <div>
                <label for="subject" class="form-label">Mata pelajaran</label>
                <select id="subject" name="subject" class="form-select">
                    <option value="">Semua mapel</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((string) $subjectId === (string) $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sort" class="form-label">Urutkan</label>
                <select id="sort" name="sort" class="form-select">
                    <option value="deadline" @selected($sort === 'deadline')>Batas terdekat</option>
                    <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                    <option value="title" @selected($sort === 'title')>Judul A–Z</option>
                </select>
            </div>
        </div>

        <div class="quiz-filter-actions">
            @if($hasFilter)
                <a href="{{ route('siswa.quizzes.index', ['tab' => $activeTab]) }}" class="btn btn-secondary">Hapus filter</a>
            @endif
            <button type="submit" class="btn btn-primary">Terapkan filter</button>
        </div>
    </form>

    {{-- Riwayat langsung tampil pada halaman Kuis Saya --}}
    @if($activeTab !== 'history' && $recentAttempts->isNotEmpty())
        <section class="card quiz-recent">
            <div class="quiz-recent-head">
                <div>
                    <h2 class="quiz-recent-title">Riwayat pengerjaan terbaru</h2>
                    <p class="quiz-recent-desc">5 pengerjaan terakhir dari total {{ $historyAttempts->total() }} pengerjaan Anda.</p>
                </div>
                <a href="{{ route('siswa.quizzes.index', array_merge(['tab' => 'history'], $filterQuery)) }}" class="quiz-recent-link">
                    Lihat semua riwayat →
                </a>
            </div>
            @include('siswa.quiz.partials.history-table', ['attemptRows' => $recentAttempts])
        </section>
    @endif

    {{-- Daftar kuis / riwayat lengkap --}}
    @if($activeTab === 'history')
        <section class="card quiz-recent">
            <div class="quiz-history-head">
                <div>
                    <h2 class="quiz-history-title">Riwayat pengerjaan kuis</h2>
                    <p class="quiz-history-desc">Kuis yang pernah Anda kerjakan, dapat difilter berdasarkan periode.</p>
                </div>
                <span class="quiz-history-count">{{ $historyAttempts->total() }} pengerjaan</span>
            </div>

            @if($historyAttempts->isEmpty())
                <div class="empty-state">
                    <p class="font-semibold text-slate-600">{{ $emptyMessages['history'] }}</p>
                    <p class="max-w-md text-xs text-slate-400">Pilih periode lain untuk melihat riwayat sebelumnya.</p>
                </div>
            @else
                @include('siswa.quiz.partials.history-table', ['attemptRows' => $historyAttempts->getCollection()])
                @if($historyAttempts->hasPages())
                    <div class="quiz-history-footer">{{ $historyAttempts->links() }}</div>
                @endif
            @endif
        </section>
    @elseif($quizzes->isEmpty())
        <div class="card">
            <div class="empty-state">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#edf4eb] text-[#17664e]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a2 2 0 01.707.293l5.414 5.414a2 2 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </span>
                <p class="font-semibold text-slate-600">{{ $emptyMessages[$activeTab] }}</p>
                <p class="max-w-md text-xs text-slate-400">Coba pilih tab lain atau ubah filter pencarian Anda.</p>
            </div>
        </div>
    @else
        <div class="quiz-grid">
            @foreach($quizzes as $quiz)
                @php
                    $attempt = $myAttempts->get($quiz->id);
                    $isNow = now()->betweenIncluded($quiz->start_time, $quiz->end_time);
                    $isFinished = $quiz->end_time->isPast();
                @endphp
                <article class="card quiz-card">
                    <div class="quiz-card-body">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="badge badge-slate font-mono">{{ $quiz->subject->code }}</span>
                            <span class="badge badge-green">{{ $quiz->schoolClass->name }}</span>
                            @if($attempt && $attempt->isInProgress())
                                <span class="badge badge-amber">Sedang dikerjakan</span>
                            @elseif($attempt && $attempt->isSubmitted())
                                <span class="badge badge-green">Selesai</span>
                            @elseif($isFinished)
                                <span class="badge badge-slate">Berakhir</span>
                            @elseif($quiz->start_time->isFuture())
                                <span class="badge badge-blue">Mendatang</span>
                            @else
                                <span class="badge badge-green">Tersedia</span>
                            @endif
                        </div>

                        <h2 class="quiz-card-title">{{ $quiz->title }}</h2>
                        <p class="quiz-card-meta">{{ $quiz->teacher->name }} &bull; {{ $quiz->duration_minutes }} menit &bull; {{ $quiz->questions_count }} soal</p>

                        <div class="quiz-card-detail-grid">
                            <div class="quiz-card-detail">
                                <span class="quiz-card-detail-label">Mulai</span>
                                <span class="quiz-card-detail-value">{{ $quiz->start_time->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <div class="quiz-card-detail">
                                <span class="quiz-card-detail-label">Berakhir</span>
                                <span class="quiz-card-detail-value">{{ $quiz->end_time->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            @if($attempt)
                                <div class="quiz-card-detail quiz-card-detail-wide">
                                    <span class="quiz-card-detail-label">Percobaan</span>
                                    <span class="quiz-card-detail-value">
                                        Ke-{{ $attempt->attempt_number }}
                                        @if($attempt->isSubmitted())
                                            &bull; Dikumpulkan {{ $attempt->submitted_at?->translatedFormat('d M Y, H:i') }}
                                        @else
                                            &bull; Sedang berlangsung
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="quiz-card-footer">
                        <span class="quiz-card-note">
                            @if($isFinished)
                                Kuis telah berakhir
                            @elseif($quiz->start_time->isFuture())
                                Dibuka {{ $quiz->start_time->translatedFormat('d M, H:i') }}
                            @else
                                Ditutup {{ $quiz->end_time->translatedFormat('d M, H:i') }}
                            @endif
                        </span>

                        @if($attempt && $attempt->isInProgress())
                            <a href="{{ route('siswa.attempts.take', $attempt) }}" class="btn btn-primary btn-xs">Lanjutkan →</a>
                        @elseif($attempt && $attempt->isSubmitted())
                            <a href="{{ route('siswa.attempts.result', $attempt) }}" class="btn btn-secondary btn-xs">
                                {{ $quiz->show_result ? 'Lihat hasil →' : 'Lihat status →' }}
                            </a>
                        @elseif($isFinished)
                            <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-semibold text-slate-400">Tidak dikerjakan</span>
                        @elseif($quiz->start_time->isFuture())
                            <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-semibold text-slate-400">Belum dimulai</span>
                        @else
                            <a href="{{ route('siswa.quizzes.show', $quiz) }}" class="btn btn-primary btn-xs">Mulai →</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @if($quizzes->hasPages())
            <div class="card p-4">{{ $quizzes->links() }}</div>
        @endif
    @endif
</div>
@endsection
