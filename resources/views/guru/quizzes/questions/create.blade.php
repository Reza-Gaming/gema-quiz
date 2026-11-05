@extends('layouts.app', ['title' => 'Tambah Soal - ' . $quiz->title])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Tambah Butir Soal Baru</h1>
            <p class="text-slate-500 text-sm">Kuis: {{ $quiz->title }} &bull; {{ $quiz->subject->code }}</p>
        </div>
        <a href="{{ route('guru.quizzes.show', $quiz) }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali ke Kuis
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8" x-data="{ type: 'multiple_choice' }">
        <!-- Tipe Soal Switcher -->
        <div class="flex items-center space-x-2 p-1.5 bg-slate-100 rounded-xl mb-6 max-w-sm">
            <button type="button" @click="type = 'multiple_choice'" :class="type === 'multiple_choice' ? 'bg-white shadow text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'" class="flex-1 py-2 text-xs rounded-lg transition text-center">
                Pilihan Ganda (PG)
            </button>
            <button type="button" @click="type = 'essay'" :class="type === 'essay' ? 'bg-white shadow text-purple-700 font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'" class="flex-1 py-2 text-xs rounded-lg transition text-center">
                Soal Esai
            </button>
        </div>

        <form action="{{ route('guru.quizzes.questions.store', $quiz) }}" method="POST" class="space-y-5">
            @csrf
            <input type="hidden" name="type" :value="type">

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pertanyaan / Isi Soal *</label>
                <textarea name="question_text" rows="4" required placeholder="Tuliskan teks pertanyaan di sini..." class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 leading-relaxed">{{ old('question_text') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Bobot Skor / Poin Maksimal *</label>
                <input type="number" step="0.5" name="score_weight" value="{{ old('score_weight', 10) }}" min="0.1" required class="w-48 px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 font-bold">
                <span class="text-[11px] text-slate-400 block mt-0.5">Poin yang diperoleh jika dijawab benar sempurna.</span>
            </div>

            <!-- Bagian Pilihan Ganda -->
            <div x-show="type === 'multiple_choice'" x-cloak class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Opsi Jawaban & Kunci Benar</span>
                    <span class="text-xs text-emerald-700 font-semibold">Pilih satu radio button sebagai kunci jawaban benar</span>
                </div>

                @foreach(['A', 'B', 'C', 'D'] as $index => $label)
                <div class="flex items-center space-x-3 p-3 rounded-xl border border-slate-200 hover:border-slate-300 transition">
                    <div class="flex items-center space-x-2">
                        <input type="radio" name="correct_option_index" value="{{ $index }}" {{ $index === 0 ? 'checked' : '' }} required class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                        <span class="w-6 h-6 rounded bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">{{ $label }}</span>
                    </div>
                    <input type="text" name="options[]" required placeholder="Isi teks pilihan {{ $label }}" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
                </div>
                @endforeach
            </div>

            <!-- Bagian Esai -->
            <div x-show="type === 'essay'" x-cloak class="space-y-4 pt-4 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Panduan / Kriteria Penilaian Guru (Opsional)</label>
                    <textarea name="grading_guidelines" rows="3" placeholder="Contoh: Siswa mendapat poin penuh 30 jika menyebutkan kedua alasan... atau kata kunci yang diharapkan." class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-purple-500">{{ old('grading_guidelines') }}</textarea>
                    <span class="text-[11px] text-slate-400 block mt-0.5">Catatan ini hanya terlihat oleh guru saat melakukan koreksi lembar jawaban esai.</span>
                </div>
            </div>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('guru.quizzes.show', $quiz) }}" class="px-5 py-2.5 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-md transition">
                    Simpan Butir Soal
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

