@extends('layouts.app', ['title' => 'Bank Soal'])

@section('content')
<div class="space-y-5">

    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang guru</p>
            <h1 class="page-header-title">Bank Soal</h1>
            <p class="page-header-desc">Kumpulan seluruh butir soal dari semua paket kuis yang Anda kelola.</p>
        </div>
        <a href="{{ route('guru.quizzes.index') }}" class="btn btn-secondary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke kuis
        </a>
    </div>

    <div class="grid grid-cols-3 gap-3">
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Total soal</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $totalQuestions }}</p>
            <p class="stat-card-sub !text-[10px]">Seluruh butir</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Pilihan ganda</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $totalMc }}</p>
            <p class="stat-card-sub !text-[10px]">Dinilai otomatis</p>
        </div>
        <div class="stat-card !rounded-xl !p-4">
            <p class="stat-card-label !normal-case !tracking-normal">Esai</p>
            <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $totalEssay }}</p>
            <p class="stat-card-sub !text-[10px]">Perlu koreksi manual</p>
        </div>
    </div>

    <form action="{{ route('guru.bank.index') }}" method="GET" class="card flex flex-col gap-3 p-4 lg:flex-row lg:flex-wrap lg:items-end">
        @if(request()->has('semester_id'))
            <input type="hidden" name="semester_id" value="{{ request('semester_id') }}">
        @endif
        <div class="flex-1">
            <label for="search" class="form-label">Cari soal</label>
            <input type="text" id="search" name="search" value="{{ request('search') }}" placeholder="Cari teks pertanyaan…" class="form-input">
        </div>
        <div class="lg:w-48">
            <label for="type" class="form-label">Tipe soal</label>
            <select id="type" name="type" class="form-select">
                <option value="">Semua tipe</option>
                <option value="multiple_choice" @selected(request('type') === 'multiple_choice')>Pilihan ganda</option>
                <option value="essay" @selected(request('type') === 'essay')>Esai</option>
            </select>
        </div>
        <div class="lg:w-52">
            <label for="subject_id" class="form-label">Mata pelajaran</label>
            <select id="subject_id" name="subject_id" class="form-select">
                <option value="">Semua mapel</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected((string) request('subject_id') === (string) $subject->id)>{{ $subject->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:w-44">
            <label for="difficulty" class="form-label">Kesulitan</label>
            <select id="difficulty" name="difficulty" class="form-select">
                <option value="">Semua tingkat</option>
                <option value="easy" @selected(request('difficulty') === 'easy')>Mudah</option>
                <option value="medium" @selected(request('difficulty') === 'medium')>Sedang</option>
                <option value="hard" @selected(request('difficulty') === 'hard')>Sukar</option>
            </select>
        </div>
        <div class="lg:w-48">
            <label for="topic" class="form-label">Topik</label>
            <select id="topic" name="topic" class="form-select">
                <option value="">Semua topik</option>
                @foreach($topics as $topic)
                    <option value="{{ $topic }}" @selected(request('topic') === $topic)>{{ $topic }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            @if(request()->hasAny(['search', 'type', 'subject_id', 'difficulty', 'topic']))
                <a href="{{ route('guru.bank.index', request()->only('semester_id')) }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="card overflow-hidden !rounded-xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="section-title !text-[15px]">Daftar butir soal</h2>
                <p class="mt-1 text-[10px] text-slate-400">{{ $questions->total() }} soal ditemukan dari {{ $teacherQuizzes->count() }} paket kuis.</p>
            </div>
        </div>

        @if($questions->isEmpty())
            <div class="empty-state">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#edf4eb] text-[#17664e]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 19.5A2.5 2.5 0 016.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                </span>
                <p class="font-semibold text-slate-600">Belum ada soal yang cocok.</p>
                <p class="max-w-md text-xs text-slate-400">Tambahkan soal melalui paket kuis, atau ubah filter pencarian Anda.</p>
            </div>
        @else
            <div class="table-scroll" role="region" aria-label="Daftar butir soal, geser untuk melihat kolom lainnya" tabindex="0">
                <table class="data-table min-w-[900px]">
                    <thead>
                        <tr>
                            <th class="w-[36%]">Pertanyaan</th>
                            <th>Tipe</th>
                            <th>Topik / kesulitan</th>
                            <th>Kuis asal</th>
                            <th>Mapel</th>
                            <th class="text-center">Opsi</th>
                            <th class="text-right">Bobot</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($questions as $question)
                            <tr>
                                <td>
                                    <div class="flex items-start gap-2.5">
                                        @if($question->image_path)
                                            <img src="{{ asset('storage/' . $question->image_path) }}" alt="" class="h-10 w-12 rounded-lg border object-cover shrink-0 bg-white">
                                        @endif
                                        <p class="text-xs font-semibold leading-relaxed text-slate-800">
                                            {{ \Illuminate\Support\Str::limit(strip_tags($question->question_text), 140) }}
                                        </p>
                                    </div>
                                </td>
                                <td>
                                    @if($question->isMultipleChoice())
                                        <span class="badge badge-blue">Pilihan ganda</span>
                                    @else
                                        <span class="badge badge-purple">Esai</span>
                                    @endif
                                </td>
                                <td>
                                    @if($question->topic)
                                        <p class="text-[11px] font-semibold text-slate-700">{{ $question->topic }}</p>
                                    @endif
                                    @php
                                        $difficultyMeta = match ($question->difficulty) {
                                            'easy' => ['Mudah', 'badge-green'],
                                            'medium' => ['Sedang', 'badge-amber'],
                                            'hard' => ['Sukar', 'badge-red'],
                                            default => [null, null],
                                        };
                                    @endphp
                                    @if($difficultyMeta[0])
                                        <span class="badge {{ $difficultyMeta[1] }} !text-[9px]">{{ $difficultyMeta[0] }}</span>
                                    @else
                                        <span class="text-[10px] text-slate-400">—</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('guru.quizzes.show', $question->quiz) }}" class="text-xs font-semibold text-[#17664e] hover:text-[#104a39]">
                                        {{ \Illuminate\Support\Str::limit($question->quiz->title, 34) }}
                                    </a>
                                    <p class="mt-0.5 text-[10px] text-slate-400">{{ $question->quiz->schoolClass->name }}</p>
                                </td>
                                <td>
                                    <span class="badge badge-slate font-mono">{{ $question->quiz->subject->code }}</span>
                                </td>
                                <td class="text-center text-xs text-slate-500">
                                    {{ $question->isMultipleChoice() ? $question->options->count() : '—' }}
                                </td>
                                <td class="text-right text-xs font-semibold text-slate-600">{{ $question->score_weight }}</td>
                                <td class="text-right">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('guru.questions.edit', $question) }}" class="btn btn-secondary !px-3 !py-1.5 !text-[11px]">Edit</a>
                                        <details class="relative">
                                            <summary class="btn btn-secondary cursor-pointer list-none !px-3 !py-1.5 !text-[11px]">Salin</summary>
                                            <form action="{{ route('guru.bank.questions.copy', $question) }}" method="POST" class="absolute right-0 z-20 mt-1 w-64 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                                                @csrf
                                                <label class="form-label !text-[10px]" for="target-{{ $question->id }}">Kuis tujuan</label>
                                                <select id="target-{{ $question->id }}" name="target_quiz_id" class="form-select !text-[11px]" required>
                                                    <option value="">Pilih kuis…</option>
                                                    @foreach($teacherQuizzes->where('id', '!=', $question->quiz_id) as $targetQuiz)
                                                        <option value="{{ $targetQuiz->id }}">{{ \Illuminate\Support\Str::limit($targetQuiz->title, 40) }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-primary mt-2 w-full !py-1.5 !text-[11px]">Salin soal</button>
                                            </form>
                                        </details>
                                        <a href="{{ route('guru.quizzes.show', $question->quiz) }}" class="text-[11px] font-semibold text-[#17664e] hover:text-[#104a39]">Lihat kuis →</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($questions->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">{{ $questions->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
