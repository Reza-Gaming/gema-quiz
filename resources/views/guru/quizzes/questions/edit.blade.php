@extends('layouts.app', ['title' => 'Edit Soal'])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Butir Soal</h1>
            <p class="text-slate-500 text-sm">Kuis: {{ $quiz->title }} &bull; Tipe: {{ $question->isMultipleChoice() ? 'Pilihan Ganda' : 'Esai' }}</p>
        </div>
        <a href="{{ route('guru.quizzes.show', $quiz) }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali ke Kuis
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <form action="{{ route('guru.questions.update', $question) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pertanyaan / Isi Soal *</label>
                <textarea name="question_text" rows="4" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 leading-relaxed">{{ old('question_text', $question->question_text) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Bobot Skor / Poin Maksimal *</label>
                <input type="number" step="0.5" name="score_weight" value="{{ old('score_weight', $question->score_weight) }}" min="0.1" required class="w-48 px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 font-bold">
            </div>

            @if($question->isMultipleChoice())
                <!-- Edit Opsi PG -->
                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Opsi Jawaban & Kunci Benar</span>
                        <span class="text-xs text-emerald-700 font-semibold">Tandai satu radio button sebagai kunci jawaban</span>
                    </div>

                    @foreach($question->options as $index => $opt)
                    <div class="flex items-center space-x-3 p-3 rounded-xl border border-slate-200 hover:border-slate-300 transition">
                        <div class="flex items-center space-x-2">
                            <input type="radio" name="correct_option_index" value="{{ $index }}" {{ $opt->is_correct ? 'checked' : '' }} required class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                            <span class="w-6 h-6 rounded bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">{{ $opt->option_label }}</span>
                        </div>
                        <input type="text" name="options[]" value="{{ old('options.' . $index, $opt->option_text) }}" required class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
                    </div>
                    @endforeach
                </div>
            @else
                <!-- Edit Esai -->
                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Panduan / Kriteria Penilaian Guru (Opsional)</label>
                        <textarea name="grading_guidelines" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-purple-500">{{ old('grading_guidelines', $question->grading_guidelines) }}</textarea>
                    </div>
                </div>
            @endif

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('guru.quizzes.show', $quiz) }}" class="px-5 py-2.5 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-md transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

