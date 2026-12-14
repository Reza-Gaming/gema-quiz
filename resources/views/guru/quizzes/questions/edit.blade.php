@extends('layouts.app', ['title' => 'Edit Soal'])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="page-header">
        <div>
            <h1 class="page-header-title">Edit Butir Soal</h1>
            <p class="page-header-desc">Kuis: {{ $quiz->title }} &bull; Tipe: {{ $question->isMultipleChoice() ? 'Pilihan Ganda' : 'Esai' }}</p>
        </div>
    </div>

    <div class="card !rounded-2xl p-6 sm:p-8">
        <form action="{{ route('guru.questions.update', $question) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="form-label">Pertanyaan / Isi Soal *</label>
                <textarea name="question_text" rows="4" required class="form-textarea leading-relaxed">{{ old('question_text', $question->question_text) }}</textarea>
                @error('question_text')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="topic">Topik / materi (opsional)</label>
                    <input type="text" id="topic" name="topic" value="{{ old('topic', $question->topic) }}" class="form-input">
                    @error('topic')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="difficulty">Tingkat kesulitan (opsional)</label>
                    <select id="difficulty" name="difficulty" class="form-select">
                        <option value="">Belum ditentukan</option>
                        <option value="easy" @selected(old('difficulty', $question->difficulty) === 'easy')>Mudah</option>
                        <option value="medium" @selected(old('difficulty', $question->difficulty) === 'medium')>Sedang</option>
                        <option value="hard" @selected(old('difficulty', $question->difficulty) === 'hard')>Sukar</option>
                    </select>
                    @error('difficulty')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <!-- Gambar Soal -->
            <div>
                <label class="form-label">Gambar Pendukung Soal / Rumus (Opsional)</label>
                @if($question->image_path)
                    <div class="mb-3 rounded-xl border border-slate-200 bg-slate-50 p-3 max-w-md">
                        <p class="text-xs font-semibold text-slate-600 mb-2">Gambar saat ini:</p>
                        <img src="{{ asset('storage/' . $question->image_path) }}" alt="Gambar Soal" class="max-h-48 rounded-lg object-contain border bg-white p-1">
                        <label class="mt-2.5 flex items-center gap-2 text-xs font-medium text-rose-600 cursor-pointer">
                            <input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            Hapus gambar ini
                        </label>
                    </div>
                @endif
                <input type="file" name="question_image" accept=".jpg,.jpeg,.png,.webp,.gif" class="form-input file:mr-4 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#17664e] hover:file:bg-emerald-100">
                <span class="text-[11px] text-slate-400 block mt-1">Pilih file baru jika ingin mengganti gambar soal (maks 3 MB).</span>
                @error('question_image')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800">
                Bobot poin soal diatur otomatis mengikuti pembagian bobot PG dan Esai di halaman detail kuis.
            </div>

            @if($question->isMultipleChoice())
                @php
                    $optionRows = $question->options()->orderBy('id')->get()->values();
                    while ($optionRows->count() < 5) {
                        $optionRows->push((object) [
                            'option_label' => chr(65 + $optionRows->count()),
                            'option_text' => '',
                            'is_correct' => false,
                        ]);
                    }
                    $oldCorrectIndex = old('correct_option_index');
                @endphp

                <!-- Edit Opsi PG -->
                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Opsi Jawaban & Kunci Benar</span>
                        <span class="text-xs text-emerald-700 font-semibold">Isi minimal 2 pilihan, maksimal 5 (A–E). Tandai satu radio sebagai kunci.</span>
                    </div>

                    @foreach($optionRows as $index => $opt)
                    @php
                        $isChecked = $oldCorrectIndex === null
                            ? (bool) $opt->is_correct
                            : (int) $oldCorrectIndex === $index;
                    @endphp
                    <div class="flex items-center space-x-3 p-3 rounded-xl border border-slate-200 hover:border-slate-300 transition">
                        <div class="flex items-center space-x-2">
                            <input type="radio" name="correct_option_index" value="{{ $index }}" {{ $isChecked ? 'checked' : '' }} required class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                            <span class="w-6 h-6 rounded bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">{{ $opt->option_label }}</span>
                        </div>
                        <input type="text" name="options[]" value="{{ old('options.' . $index, $opt->option_text) }}" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
                    </div>
                    @endforeach
                    @error('options')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            @else
                @php
                    $rubricRows = collect(old('rubric', is_array($question->rubric) ? $question->rubric : []))
                        ->map(fn ($row) => [
                            'criterion' => (string) ($row['criterion'] ?? ''),
                            'points' => (float) ($row['points'] ?? 0),
                        ])
                        ->values();
                    if ($rubricRows->isEmpty()) {
                        $rubricRows = collect([['criterion' => '', 'points' => 0]]);
                    }
                @endphp
                <!-- Edit Esai -->
                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div>
                        <label class="form-label">Panduan / Kriteria Penilaian Guru (Opsional)</label>
                        <textarea name="grading_guidelines" rows="3" class="form-textarea">{{ old('grading_guidelines', $question->grading_guidelines) }}</textarea>
                    </div>

                    <div x-data='{ rows: @json($rubricRows) }' class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-700">Rubrik penilaian terstruktur (opsional)</p>
                                <p class="text-[11px] text-slate-400">Pecah penilaian menjadi beberapa kriteria. Guru akan menilai tiap kriteria saat koreksi.</p>
                            </div>
                            <button type="button" @click="rows.push({ criterion: '', points: 0 })" class="btn btn-secondary !px-3 !py-1.5 !text-[11px]">Tambah kriteria</button>
                        </div>

                        <div class="mt-3 space-y-2">
                            <template x-for="(row, rowIndex) in rows" :key="rowIndex">
                                <div class="flex items-center gap-2">
                                    <input type="text" x-bind:name="`rubric[${rowIndex}][criterion]`" x-model="row.criterion" placeholder="Contoh: Menjelaskan konsep dasar" class="form-input flex-1 !text-xs">
                                    <input type="number" x-bind:name="`rubric[${rowIndex}][points]`" x-model.number="row.points" min="0" step="0.5" placeholder="Poin" class="form-input w-24 !text-xs">
                                    <button type="button" @click="rows.splice(rowIndex, 1)" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                </div>
                            </template>
                            <p x-show="rows.length === 0" class="text-[11px] italic text-slate-400">Belum ada kriteria. Tambahkan bila ingin menilai per aspek.</p>
                        </div>
                        @error('rubric')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endif

            <div class="flex justify-end gap-3 pt-4">
                <a href="{{ route('guru.quizzes.show', $quiz) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

