@extends('layouts.app', ['title' => 'Pratinjau Import Soal - ' . $quiz->title])

@section('content')
@php
    $mcCount = collect($questions)->where('type', 'multiple_choice')->count();
    $essayCount = collect($questions)->where('type', 'essay')->count();
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-800">Langkah 2 dari 2</span>
                <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">{{ $quiz->subject->code }} &bull; Kelas {{ $quiz->schoolClass->name }}</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Pratinjau Soal Hasil Import</h1>
            <p class="text-sm text-slate-500 mt-1">Periksa kembali soal di bawah. Anda bisa langsung mengedit atau menghapus soal sebelum diimpor.</p>
        </div>
    </div>

    @if($duplicateCount > 0)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ $duplicateCount }} soal dengan tipe dan teks yang sama sudah ada di kuis, jadi dilewati. Soal lama tidak dihapus atau diperbarui.
        </div>
    @endif

    <!-- Summary -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start space-x-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">File yang diunggah</p>
                    <p class="text-sm font-bold text-slate-800 break-words">{{ $filename }}</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Tidak ada soal yang tersimpan sebelum Anda menekan tombol konfirmasi.</p>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center flex-shrink-0">
                <div class="px-4 py-2 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="block text-lg font-bold text-slate-800">{{ count($questions) }}</span>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Total Soal</span>
                </div>
                <div class="px-4 py-2 rounded-xl bg-blue-50 border border-blue-200">
                    <span class="block text-lg font-bold text-blue-800">{{ $mcCount }}</span>
                    <span class="text-[10px] font-bold text-blue-600 uppercase tracking-wider">PG</span>
                </div>
                <div class="px-4 py-2 rounded-xl bg-purple-50 border border-purple-200">
                    <span class="block text-lg font-bold text-purple-800">{{ $essayCount }}</span>
                    <span class="text-[10px] font-bold text-purple-600 uppercase tracking-wider">Esai</span>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-xs text-slate-500">
                Bobot nilai mengikuti pengaturan kuis:
                <span class="font-bold text-slate-800">PG {{ $quiz->weight_mc }} poin</span>
                @if($mcTotal > 0)
                    <span class="text-slate-400">({{ $mcTotal }} soal)</span>
                @else
                    <span class="text-amber-600">(belum ada soal PG)</span>
                @endif
                &bull;
                <span class="font-bold text-slate-800">Esai {{ $quiz->weight_essay }} poin</span>
                @if($essayTotal > 0)
                    <span class="text-slate-400">({{ $essayTotal }} soal)</span>
                @else
                    <span class="text-amber-600">(belum ada soal esai)</span>
                @endif
            </p>

            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                <button type="submit" form="preview-bulk-form" class="btn btn-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan Semua Perubahan</span>
                </button>
                <form action="{{ route('guru.quizzes.questions.import.confirm', $quiz) }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <a href="{{ route('guru.quizzes.questions.import', $quiz) }}" class="btn btn-secondary">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary !whitespace-normal text-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Konfirmasi &amp; Import {{ count($questions) }} Soal</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Form hapus dipisah agar tidak bersarang di dalam form edit massal -->
    @foreach($questions as $index => $question)
        <form id="preview-delete-{{ $index }}" action="{{ route('guru.quizzes.questions.import.preview.destroy', [$quiz, $index]) }}" method="POST" class="hidden" data-confirm="Hapus soal nomor {{ $question['number'] }} dari pratinjau import?">
            @csrf
            @method('DELETE')
            <input type="hidden" name="token" value="{{ $token }}">
        </form>
    @endforeach

    <!-- Semua soal langsung dapat diedit dalam satu form -->
    <form id="preview-bulk-form" action="{{ route('guru.quizzes.questions.import.preview.bulk', $quiz) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800">
            Semua soal di bawah langsung dapat diedit tanpa menekan tombol Edit. Ubah teks soal, opsi jawaban, atau kunci jawaban, lalu klik <span class="font-bold">Simpan Semua Perubahan</span>.
        </div>

        @foreach($questions as $index => $question)
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">
                            {{ $question['number'] }}
                        </span>
                        @if($question['type'] === 'multiple_choice')
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">Pilihan Ganda</span>
                        @else
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-100 text-purple-800 uppercase tracking-wider">Esai</span>
                        @endif
                        <span class="text-xs text-slate-400">&bull;</span>
                        <span class="text-xs font-bold text-slate-600">Bobot {{ rtrim(rtrim(number_format((float) $question['score_weight'], 2, ',', '.'), '0'), ',') }} poin</span>
                    </div>

                    <button type="submit" form="preview-delete-{{ $index }}" class="flex-shrink-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-bold transition">
                        Hapus
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pertanyaan / Isi Soal *</label>
                        <textarea name="questions[{{ $index }}][question_text]" rows="3" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 leading-relaxed">{{ $question['question_text'] }}</textarea>
                    </div>

                    @if(!empty($question['image_path']))
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3 max-w-sm">
                            <span class="block text-[11px] font-bold text-emerald-800 uppercase tracking-wider mb-1.5">Gambar / Rumus Terdeteksi:</span>
                            <img src="{{ asset('storage/' . $question['image_path']) }}" alt="Gambar Soal" class="max-h-36 rounded-lg border bg-white p-1 object-contain">
                        </div>
                    @endif

                    @if($question['type'] === 'multiple_choice')
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-1">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Opsi Jawaban &amp; Kunci Benar</span>
                                <span class="text-[11px] text-emerald-700 font-semibold">Pilih satu kunci jawaban</span>
                            </div>

                            @foreach($question['options'] as $optionIndex => $option)
                                <div class="flex items-center space-x-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60">
                                    <div class="flex items-center space-x-2">
                                        <input type="radio" name="questions[{{ $index }}][correct_option_index]" value="{{ $optionIndex }}" {{ $option['is_correct'] ? 'checked' : '' }} required class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                                        <span class="w-6 h-6 rounded bg-white border border-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center">{{ $option['label'] }}</span>
                                    </div>
                                    <input type="text" name="questions[{{ $index }}][options][]" value="{{ $option['text'] }}" required class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Panduan / Kriteria Penilaian Guru (Opsional)</label>
                            <textarea name="questions[{{ $index }}][grading_guidelines]" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-purple-500">{{ $question['grading_guidelines'] }}</textarea>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center justify-center space-x-2 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Simpan Semua Perubahan</span>
            </button>
        </div>
    </form>

    <!-- Bottom Action -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs text-slate-500">
            Semua soal di atas langsung dapat diedit. Setelah diimpor, soal juga masih bisa diedit atau dihapus dari halaman detail kuis.
        </p>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <button type="submit" form="preview-bulk-form" class="inline-flex items-center justify-center space-x-2 px-5 py-2.5 bg-white border border-emerald-300 hover:bg-emerald-50 text-emerald-700 rounded-xl text-sm font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Simpan Semua Perubahan</span>
            </button>
            <form action="{{ route('guru.quizzes.questions.import.confirm', $quiz) }}" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <button type="submit" class="inline-flex items-center justify-center space-x-2 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Konfirmasi &amp; Import {{ count($questions) }} Soal</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
