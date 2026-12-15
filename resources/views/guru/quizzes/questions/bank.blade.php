@extends('layouts.app', ['title' => 'Bank Soal - ' . $quiz->title])

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">
                    {{ $quiz->subject->code }} &bull; {{ $quiz->subject->name }}
                </span>
                <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Kelas {{ $quiz->schoolClass->name }}
                </span>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Tambah Soal dari Bank Soal</h1>
            <p class="text-sm text-slate-500 mt-1">
                Pilih soal dari paket kuis Anda yang lain untuk disalin ke
                <span class="font-semibold text-slate-700">{{ $quiz->title }}</span>.
            </p>
        </div>
        <a href="{{ route('guru.quizzes.show', $quiz) }}" class="inline-flex items-center text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali ke Kuis
        </a>
    </div>

    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800">
        Soal yang dipilih akan disalin ke kuis ini beserta pilihan jawaban dan kuncinya. Soal asli di kuis sumber tidak berubah. Bobot nilai dibagi ulang otomatis.
    </div>

    <!-- Filter Bank Soal -->
    <form action="{{ route('guru.quizzes.questions.bank', $quiz) }}" method="GET" class="card flex flex-col gap-3 p-4 lg:flex-row lg:flex-wrap lg:items-end">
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
        <div class="lg:w-52">
            <label for="quiz_id" class="form-label">Asal kuis</label>
            <select id="quiz_id" name="quiz_id" class="form-select">
                <option value="">Semua kuis</option>
                @foreach($sourceQuizzes as $sourceQuiz)
                    <option value="{{ $sourceQuiz->id }}" @selected((string) request('quiz_id') === (string) $sourceQuiz->id)>
                        {{ \Illuminate\Support\Str::limit($sourceQuiz->title, 44) }}{{ $sourceQuiz->schoolClass ? ' — ' . $sourceQuiz->schoolClass->name : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            @if(request()->hasAny(['search', 'type', 'subject_id', 'quiz_id']))
                <a href="{{ route('guru.quizzes.questions.bank', $quiz) }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <form action="{{ route('guru.quizzes.questions.bank.copy', $quiz) }}" method="POST" x-data="{ selected: [] }" class="space-y-4">
        @csrf

        <div class="card overflow-hidden !rounded-xl">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Soal tersedia ({{ $questions->total() }})</h2>
                    <p class="mt-1 text-[10px] text-slate-400">
                        Dari {{ $sourceQuizCount }} paket kuis lain &bull; total {{ $availableCount }} soal di Bank Soal Anda.
                    </p>
                </div>
                @if($questions->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="bank-picker-mini-btn" @click="selected = @js($pageQuestionIds)">Pilih semua di halaman ini</button>
                        <button type="button" class="bank-picker-mini-btn" @click="selected = []">Kosongkan</button>
                    </div>
                @endif
            </div>

            @if($errors->has('question_ids'))
                <div class="mx-4 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 sm:mx-5">
                    {{ $errors->first('question_ids') }}
                </div>
            @endif

            @if($questions->isEmpty())
                <div class="empty-state">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#edf4eb] text-[#17664e]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 19.5A2.5 2.5 0 016.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                    </span>
                    <p class="font-semibold text-slate-600">Belum ada soal Bank Soal yang cocok.</p>
                    <p class="max-w-md text-xs text-slate-400">
                        Tambahkan soal melalui paket kuis lain terlebih dahulu, atau ubah filter pencarian Anda.
                    </p>
                    <a href="{{ route('guru.bank.index') }}" class="btn btn-secondary mt-3">Buka Bank Soal</a>
                </div>
            @else
                <div class="bank-picker-list">
                    @foreach($questions as $question)
                        <label class="bank-picker-item">
                            <input type="checkbox" name="question_ids[]" value="{{ $question->id }}" x-model="selected" class="bank-picker-check">
                            <span class="bank-picker-body">
                                <span class="bank-picker-meta">
                                    @if($question->isMultipleChoice())
                                        <span class="badge badge-blue">Pilihan ganda</span>
                                    @else
                                        <span class="badge badge-purple">Esai</span>
                                    @endif
                                    <span>Kuis: {{ \Illuminate\Support\Str::limit($question->quiz->title, 36) }}</span>
                                    <span>{{ $question->quiz->subject->code }} &bull; Kelas {{ $question->quiz->schoolClass->name }}</span>
                                    @if($question->topic)
                                        <span>Topik: {{ $question->topic }}</span>
                                    @endif
                                    @if($question->difficulty)
                                        <span>
                                            Kesulitan:
                                            {{ match ($question->difficulty) { 'easy' => 'Mudah', 'medium' => 'Sedang', 'hard' => 'Sukar', default => $question->difficulty } }}
                                        </span>
                                    @endif
                                </span>
                                <span class="bank-picker-text">
                                    {{ \Illuminate\Support\Str::limit(strip_tags($question->question_text), 240) }}
                                </span>
                                @if($question->image_path)
                                    <img src="{{ asset('storage/' . $question->image_path) }}" alt="" class="mt-2 h-20 rounded-lg border border-slate-200 bg-white object-contain">
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>

                @if($questions->hasPages())
                    <div class="border-t border-slate-100 px-5 py-3">{{ $questions->links() }}</div>
                @endif
            @endif
        </div>

        <div class="bank-picker-submitbar">
            <p class="text-xs text-slate-500">
                <span class="font-bold text-[#17664e]" x-text="selected.length">0</span>
                soal dipilih untuk ditambahkan ke kuis ini.
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('guru.quizzes.show', $quiz) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary" :disabled="selected.length === 0">Tambahkan ke Kuis</button>
            </div>
        </div>
    </form>
</div>
@endsection
