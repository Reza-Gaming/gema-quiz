@extends('layouts.app', ['title' => 'Koreksi Lembar Esai - ' . $attempt->student->name])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 mt-1">Pemeriksaan Jawaban Esai</h1>
            <p class="text-slate-500 text-sm">
                Siswa: <span class="font-bold text-slate-700">{{ $attempt->student->name }}</span> ({{ $attempt->student->username }}) &bull; Kuis: {{ $attempt->quiz->title }}
            </p>
        </div>
        <div class="text-right">
            <span class="text-xs text-slate-400 block uppercase font-semibold">Skor Pilihan Ganda (Otomatis)</span>
            <span class="text-xl font-extrabold text-emerald-700">{{ $attempt->mc_score ?? 0 }} / {{ $attempt->quiz->weight_mc }}</span>
        </div>
    </div>

    <!-- Alert / Petunjuk Penilaian -->
    <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 text-xs text-blue-900 flex items-start space-x-3">
        <svg class="w-5 h-5 text-blue-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
        <div class="leading-relaxed">
            <span class="font-bold">Formula PRD:</span> Nilai Akhir dihitung dengan proporsi kontribusi skor esai terhadap bobot esai kuis ({{ $attempt->quiz->weight_essay }}%). Masukkan skor untuk tiap butir esai tidak melebihi poin maksimal butir tersebut.
        </div>
    </div>

    <form action="{{ route('guru.attempts.grade.save', $attempt) }}" method="POST" class="space-y-6">
        @csrf

        @foreach($essayAnswers as $index => $answer)
        @php
            $q = $answer->question;
            $existingScore = old("grades.{$index}.score", $answer->essayGrade?->score ?? 0);
            $existingFeedback = old("grades.{$index}.feedback", $answer->essayGrade?->teacher_feedback ?? '');
            $rubric = is_array($q->rubric) ? $q->rubric : [];
            $rubricRows = [];
            if ($rubric !== []) {
                $oldRubric = old("grades.{$index}.rubric", []);
                $existingRubric = $answer->essayGrade?->rubric_scores ?? [];
                foreach (array_values($rubric) as $ci => $criterion) {
                    $earned = $oldRubric[$ci] ?? ($existingRubric[$ci]['earned'] ?? 0);
                    $rubricRows[] = [
                        'criterion' => (string) ($criterion['criterion'] ?? ''),
                        'max' => (float) ($criterion['points'] ?? 0),
                        'earned' => (float) $earned,
                    ];
                }
            }
        @endphp
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 space-y-4" x-data='{ rows: @json($rubricRows), get total() { return this.rows.reduce((sum, row) => sum + (Number(row.earned) || 0), 0); } }'>
            <input type="hidden" name="grades[{{ $index }}][answer_id]" value="{{ $answer->id }}">

            <div class="flex items-start justify-between">
                <div class="flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-lg bg-purple-100 text-purple-800 font-bold text-xs flex items-center justify-center">
                        E{{ $index + 1 }}
                    </span>
                    <span class="text-xs font-bold uppercase tracking-wider text-purple-700">Soal Esai</span>
                </div>
                <div class="text-xs font-semibold text-slate-500">
                    Poin Maksimal Soal: <span class="font-bold text-slate-800">{{ $q->score_weight }}</span>
                </div>
            </div>

            <!-- Pertanyaan -->
            <div class="text-sm font-semibold text-slate-800 bg-slate-50 p-4 rounded-xl border border-slate-100 leading-relaxed">
                {!! nl2br(e($q->question_text)) !!}
                @if($q->image_path)
                    <div class="mt-3">
                        <img src="{{ asset('storage/' . $q->image_path) }}" alt="Gambar Soal" class="max-h-60 rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm object-contain">
                    </div>
                @endif
            </div>

            <!-- Panduan Guru (jika ada) -->
            @if($q->grading_guidelines)
            <div class="text-xs bg-amber-50/70 p-3 rounded-xl border border-amber-200 text-amber-900">
                <span class="font-bold block mb-0.5">Panduan / Rubrik Penilaian:</span>
                {{ $q->grading_guidelines }}
            </div>
            @endif

            <!-- Jawaban Siswa -->
            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                    Jawaban yang Ditulis Siswa:
                </label>
                <div class="p-4 rounded-xl border {{ empty($answer->essay_answer) ? 'bg-rose-50 border-rose-200 text-rose-700 italic' : 'bg-white border-slate-200 text-slate-800' }} text-sm font-mono leading-relaxed whitespace-pre-wrap min-h-[90px]">
                    {{ $answer->essay_answer ?: '(Siswa tidak mengisi jawaban esai ini / jawaban kosong)' }}
                </div>
            </div>

            <!-- Input Nilai & Feedback Guru -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Beri Nilai (Maks: {{ $q->score_weight }}) *
                    </label>
                    @if($rubricRows !== [])
                        <input type="number" step="0.01" name="grades[{{ $index }}][score]" x-bind:value="total.toFixed(2)" readonly class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm font-bold text-slate-800">
                        <span class="mt-1 block text-[10px] text-slate-400">Dihitung otomatis dari rubrik di bawah.</span>
                    @else
                        <input type="number" step="0.5" name="grades[{{ $index }}][score]" value="{{ $existingScore }}" min="0" max="{{ $q->score_weight }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-bold text-slate-800 focus:ring-2 focus:ring-emerald-500">
                    @endif
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Catatan / Feedback Guru untuk Siswa (Opsional)
                    </label>
                    <input type="text" name="grades[{{ $index }}][feedback]" value="{{ $existingFeedback }}" placeholder="Contoh: Penjelasan cukup baik namun kurang menyertakan contoh sintaks." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            @if($rubricRows !== [])
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Rubrik penilaian terstruktur</p>
                        <p class="text-xs font-semibold text-emerald-800">Total: <span x-text="total.toFixed(2)"></span> / {{ $q->score_weight }}</p>
                    </div>
                    <div class="mt-3 space-y-2">
                        <template x-for="(row, rowIndex) in rows" :key="rowIndex">
                            <div class="flex items-center gap-3 rounded-lg bg-white px-3 py-2 ring-1 ring-emerald-100">
                                <span class="w-6 shrink-0 text-[11px] font-bold text-slate-400" x-text="rowIndex + 1"></span>
                                <span class="min-w-0 flex-1 text-xs font-medium text-slate-700" x-text="row.criterion"></span>
                                <span class="shrink-0 text-[10px] text-slate-400">maks <span x-text="row.max"></span></span>
                                <input type="number" x-bind:name="`grades[{{ $index }}][rubric][${rowIndex}]`" x-model.number="row.earned" min="0" x-bind:max="row.max" step="0.5" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-right text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500">
                            </div>
                        </template>
                    </div>
                </div>
            @endif
        </div>
        @endforeach

        <div class="flex flex-col-reverse items-stretch gap-3 pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('guru.quizzes.attempts.index', $attempt->quiz_id) }}" class="btn btn-secondary sm:w-auto">
                Batal
            </a>
            <button type="submit" class="btn btn-primary !whitespace-normal text-center sm:w-auto">
                Simpan Penilaian & Perbarui Nilai Akhir
            </button>
        </div>
    </form>
</div>
@endsection

