@extends('layouts.app', ['title' => 'Edit Semua Soal - ' . $quiz->title])

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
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
            <h1 class="text-2xl font-bold text-slate-800">Edit Semua Butir Soal</h1>
            <p class="text-sm text-slate-500 mt-1">Kuis: {{ $quiz->title }} &bull; {{ $questions->count() }} soal</p>
        </div>
        <a href="{{ route('guru.quizzes.show', $quiz) }}" class="inline-flex items-center text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali ke Kuis
        </a>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-sm text-rose-800 space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Form hapus dipisah agar tidak bersarang di dalam form edit massal -->
    @foreach($questions as $index => $question)
        <form id="bulk-delete-{{ $question->id }}" action="{{ route('guru.questions.destroy', $question) }}" method="POST" class="hidden" data-confirm="Hapus butir soal nomor {{ $index + 1 }}?">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

    <form id="bulk-edit-form" action="{{ route('guru.quizzes.questions.bulk-update', $quiz) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800">
            Semua soal di bawah langsung dapat diedit tanpa menekan tombol Edit satu per satu. Ubah teks, opsi, atau kunci jawaban lalu klik <span class="font-bold">Simpan Semua Perubahan</span>.
        </div>

        @forelse($questions as $index => $question)
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">
                            {{ $index + 1 }}
                        </span>
                        @if($question->isMultipleChoice())
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">Pilihan Ganda</span>
                        @else
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-100 text-purple-800 uppercase tracking-wider">Esai</span>
                        @endif
                        <span class="text-xs text-slate-400">&bull;</span>
                        <span class="text-xs font-bold text-slate-600">Bobot {{ rtrim(rtrim(number_format((float) $question->score_weight, 2, ',', '.'), '0'), ',') }} poin</span>
                    </div>

                    <button type="submit" form="bulk-delete-{{ $question->id }}" class="flex-shrink-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-bold transition">
                        Hapus
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pertanyaan / Isi Soal *</label>
                        <textarea name="questions[{{ $question->id }}][question_text]" rows="3" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 leading-relaxed">{{ $question->question_text }}</textarea>
                    </div>

                    @if($question->isMultipleChoice())
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-1">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Opsi Jawaban &amp; Kunci Benar</span>
                                <span class="text-[11px] text-emerald-700 font-semibold">Pilih satu kunci jawaban</span>
                            </div>

                            @foreach($question->options as $optionIndex => $option)
                                <div class="flex items-center space-x-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60">
                                    <div class="flex items-center space-x-2">
                                        <input type="radio" name="questions[{{ $question->id }}][correct_option_index]" value="{{ $optionIndex }}" {{ $option->is_correct ? 'checked' : '' }} required class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                                        <span class="w-6 h-6 rounded bg-white border border-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center">{{ $option->option_label }}</span>
                                    </div>
                                    <input type="text" name="questions[{{ $question->id }}][options][]" value="{{ $option->option_text }}" required class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Panduan / Kriteria Penilaian Guru (Opsional)</label>
                            <textarea name="questions[{{ $question->id }}][grading_guidelines]" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-purple-500">{{ $question->grading_guidelines }}</textarea>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-12 text-center border border-slate-200">
                <h3 class="font-bold text-slate-800 text-sm">Belum Ada Soal</h3>
                <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1 mb-4">Tambahkan soal terlebih dahulu sebelum menggunakan edit massal.</p>
                <a href="{{ route('guru.quizzes.questions.create', $quiz) }}" class="inline-block px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm">
                    + Tambah Soal
                </a>
            </div>
        @endforelse

        @if($questions->isNotEmpty())
            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center justify-center space-x-2 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan Semua Perubahan</span>
                </button>
            </div>
        @endif
    </form>
</div>
@endsection
