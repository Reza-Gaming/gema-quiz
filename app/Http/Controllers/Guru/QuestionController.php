<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Services\QuestionWeightBalancer;
use App\Services\WordQuestionImporter;
use App\Services\WordQuestionTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function create(Quiz $quiz): View|RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($this->quizHasAttempts($quiz)) {
            return $this->structuralChangeGuard($quiz);
        }

        return view('guru.quizzes.questions.create', compact('quiz'));
    }

    public function store(Request $request, Quiz $quiz, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($this->quizHasAttempts($quiz)) {
            return $this->structuralChangeGuard($quiz);
        }

        $type = $request->input('type');

        $imagePath = null;
        if ($request->hasFile('question_image')) {
            $request->validate([
                'question_image' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:3072'],
            ], [
                'question_image.image' => 'File harus berupa gambar.',
                'question_image.max'   => 'Ukuran gambar maksimal 3 MB.',
            ]);
            $imagePath = $request->file('question_image')->store('questions', 'public');
        }

        if ($type === 'multiple_choice') {
            $validated = $request->validate([
                'type'                 => ['required', 'in:multiple_choice'],
                'question_text'        => ['required', 'string'],
                'topic'                => ['nullable', 'string', 'max:120'],
                'difficulty'           => ['nullable', 'in:easy,medium,hard'],
                'options'              => ['required', 'array', 'min:2', 'max:5'],
                'options.*'            => ['nullable', 'string'],
                'correct_option_index' => ['required', 'integer', 'min:0'],
            ]);

            $normalized = $this->normalizeManualOptions($validated['options'], $validated['correct_option_index']);

            if (isset($normalized['error'])) {
                return back()->withInput()->withErrors([
                    $normalized['error'] => $normalized['error'] === 'options'
                        ? 'Isi minimal 2 pilihan jawaban.'
                        : 'Kunci jawaban harus menunjuk salah satu pilihan jawaban yang tersedia.',
                ]);
            }

            $options = $normalized['options'];
            $correctIndex = $normalized['correct_index'];

            DB::transaction(function () use ($quiz, $validated, $options, $correctIndex, $weightBalancer, $imagePath) {
                $question = Question::create([
                    'quiz_id'       => $quiz->id,
                    'type'          => 'multiple_choice',
                    'question_text' => $validated['question_text'],
                    'topic'         => $validated['topic'] ?? null,
                    'difficulty'    => $validated['difficulty'] ?? null,
                    'image_path'    => $imagePath,
                    'score_weight'  => WordQuestionImporter::DEFAULT_SCORE,
                ]);

                $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                foreach ($options as $idx => $optText) {
                    QuestionOption::create([
                        'question_id'  => $question->id,
                        'option_label' => $labels[$idx] ?? chr(65 + $idx),
                        'option_text'  => $optText,
                        'is_correct'   => $correctIndex === (int) $idx,
                    ]);
                }

                $weightBalancer->rebalance($quiz);
            });
        } elseif ($type === 'essay') {
            $validated = $request->validate([
                'type'               => ['required', 'in:essay'],
                'question_text'      => ['required', 'string'],
                'topic'              => ['nullable', 'string', 'max:120'],
                'difficulty'         => ['nullable', 'in:easy,medium,hard'],
                'grading_guidelines' => ['nullable', 'string'],
                'rubric'             => ['nullable', 'array', 'max:20'],
                'rubric.*.criterion' => ['nullable', 'string', 'max:200'],
                'rubric.*.points'    => ['nullable', 'numeric', 'min:0', 'max:1000'],
            ]);

            DB::transaction(function () use ($quiz, $validated, $weightBalancer, $imagePath) {
                Question::create([
                    'quiz_id'            => $quiz->id,
                    'type'               => 'essay',
                    'question_text'      => $validated['question_text'],
                    'topic'              => $validated['topic'] ?? null,
                    'difficulty'         => $validated['difficulty'] ?? null,
                    'image_path'         => $imagePath,
                    'score_weight'       => WordQuestionImporter::DEFAULT_SCORE,
                    'grading_guidelines' => $validated['grading_guidelines'] ?? null,
                    'rubric'             => $this->normalizeRubric($validated['rubric'] ?? []),
                ]);

                $weightBalancer->rebalance($quiz);
            });
        } else {
            return back()->with('error', 'Tipe soal tidak valid.');
        }

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Butir soal berhasil ditambahkan.');
    }

    public function importForm(Quiz $quiz): View|RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($this->quizHasAttempts($quiz)) {
            return $this->structuralChangeGuard($quiz);
        }

        $quiz->loadMissing(['subject', 'schoolClass']);

        return view('guru.quizzes.questions.import', compact('quiz'));
    }

    public function importPreview(Request $request, Quiz $quiz, WordQuestionImporter $importer, QuestionWeightBalancer $weightBalancer): View|RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($this->quizHasAttempts($quiz)) {
            return $this->structuralChangeGuard($quiz);
        }

        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Word (.docx) yang ingin diimpor.',
            'file.file'     => 'File soal tidak valid.',
            'file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        $file = $request->file('file');

        if (strtolower($file->getClientOriginalExtension()) !== 'docx') {
            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Format file harus .docx. Jika file Anda masih .doc, buka di Word lalu pilih Save As > Word Document (*.docx).');
        }

        $result = $importer->parse($file->getRealPath());

        if ($result['errors'] !== []) {
            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('import_errors', array_slice($result['errors'], 0, 60))
                ->with('error', 'File Word belum bisa diimpor. Periksa daftar kesalahan di bawah, lalu unggah ulang.');
        }

        if ($result['questions'] === []) {
            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Tidak ada soal yang terbaca. Pastikan setiap soal diawali nomor urut, misalnya "1. ...", "2. ...".');
        }

        $knownQuestionKeys = [];
        foreach ($quiz->questions()->get(['type', 'question_text']) as $existingQuestion) {
            $knownQuestionKeys[$this->importQuestionKey($existingQuestion->type, $existingQuestion->question_text)] = true;
        }

        $questions = [];
        $duplicateCount = 0;
        foreach ($result['questions'] as $question) {
            $type = ($question['type'] ?? null) === 'multiple_choice' ? 'multiple_choice' : 'essay';
            $key = $this->importQuestionKey($type, $question['question_text']);

            if (isset($knownQuestionKeys[$key])) {
                $duplicateCount++;

                continue;
            }

            $knownQuestionKeys[$key] = true;
            $questions[] = $question;
        }

        if ($questions === []) {
            session()->forget('word_import_preview');

            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Semua soal dalam file sudah ada di kuis. Tidak ada soal baru untuk diimpor.');
        }

        $questions = $weightBalancer->withBalancedWeights($quiz, $questions);

        $preview = [
            'token'           => Str::random(40),
            'quiz_id'         => $quiz->id,
            'filename'        => $file->getClientOriginalName(),
            'questions'       => $questions,
            'duplicate_count' => $duplicateCount,
            'created_at'      => now()->timestamp,
        ];

        session()->put('word_import_preview', $preview);

        return view('guru.quizzes.questions.import-preview', $this->previewViewData($quiz, $preview));
    }

    public function importPreviewShow(Quiz $quiz): View|RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $preview = $this->activePreview($quiz);

        if ($preview === null) {
            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Sesi pratinjau sudah tidak berlaku. Silakan unggah ulang file Word.');
        }

        return view('guru.quizzes.questions.import-preview', $this->previewViewData($quiz, $preview));
    }

    public function importPreviewBulkUpdate(Request $request, Quiz $quiz, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $token = $request->validate([
            'token' => ['required', 'string'],
        ])['token'];

        $preview = $this->activePreview($quiz, $token);

        if ($preview === null) {
            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Sesi pratinjau sudah tidak berlaku. Silakan unggah ulang file Word.');
        }

        $validated = $request->validate([
            'questions'                          => ['required', 'array'],
            'questions.*.question_text'          => ['required', 'string'],
            'questions.*.options'                => ['sometimes', 'array', 'min:2'],
            'questions.*.options.*'              => ['required', 'string'],
            'questions.*.correct_option_index'   => ['nullable', 'integer'],
            'questions.*.grading_guidelines'     => ['nullable', 'string'],
        ]);

        $labels = ['A', 'B', 'C', 'D', 'E', 'F'];

        foreach ($preview['questions'] as $index => &$question) {
            $data = $validated['questions'][$index] ?? null;

            if ($data === null) {
                continue;
            }

            $question['question_text'] = $data['question_text'];

            if (($question['type'] ?? null) === 'multiple_choice') {
                $optionValues = array_values($data['options'] ?? []);
                $correctIndex = (int) ($data['correct_option_index'] ?? 0);

                if (count($optionValues) < 2) {
                    return redirect()
                        ->route('guru.quizzes.questions.import.preview.show', $quiz)
                        ->with('error', "Soal nomor {$question['number']} harus memiliki minimal 2 pilihan jawaban.");
                }

                if (! $this->isValidCorrectIndex($optionValues, $correctIndex)) {
                    return redirect()
                        ->route('guru.quizzes.questions.import.preview.show', $quiz)
                        ->with('error', "Kunci jawaban soal nomor {$question['number']} harus menunjuk salah satu pilihan yang tersedia.");
                }

                $options = [];

                foreach ($optionValues as $optionIndex => $optionText) {
                    $label = $labels[$optionIndex] ?? chr(65 + $optionIndex);

                    $options[] = [
                        'label'      => $label,
                        'text'       => trim($optionText),
                        'is_correct' => $optionIndex === $correctIndex,
                    ];

                    if ($optionIndex === $correctIndex) {
                        $question['correct_label'] = $label;
                    }
                }

                $question['options'] = $options;
            } else {
                $question['grading_guidelines'] = trim((string) ($data['grading_guidelines'] ?? '')) ?: null;
            }
        }

        unset($question);

        $preview['questions'] = $weightBalancer->withBalancedWeights($quiz, $preview['questions']);

        session()->put('word_import_preview', $preview);

        return redirect()
            ->route('guru.quizzes.questions.import.preview.show', $quiz)
            ->with('success', 'Perubahan pada semua soal berhasil disimpan.');
    }

    public function importPreviewUpdate(Request $request, Quiz $quiz, int $index, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $token = $request->validate([
            'token' => ['required', 'string'],
        ])['token'];

        $preview = $this->activePreview($quiz, $token);

        if ($preview === null || ! isset($preview['questions'][$index])) {
            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Sesi pratinjau sudah tidak berlaku. Silakan unggah ulang file Word.');
        }

        $question = $preview['questions'][$index];

        if (($question['type'] ?? null) === 'multiple_choice') {
            $validated = $request->validate([
                'question_text'        => ['required', 'string'],
                'options'              => ['required', 'array', 'min:2'],
                'options.*'            => ['required', 'string'],
                'correct_option_index' => ['required', 'integer', 'min:0'],
            ]);

            $optionValues = array_values($validated['options']);
            $correctIndex = (int) $validated['correct_option_index'];

            if (! $this->isValidCorrectIndex($optionValues, $correctIndex)) {
                return back()->withInput()->withErrors([
                    'correct_option_index' => 'Kunci jawaban harus menunjuk salah satu pilihan jawaban yang tersedia.',
                ]);
            }

            $labels = ['A', 'B', 'C', 'D', 'E', 'F'];

            $options = [];

            foreach ($optionValues as $optionIndex => $optionText) {
                $label = $labels[$optionIndex] ?? chr(65 + $optionIndex);

                $options[] = [
                    'label'      => $label,
                    'text'       => trim($optionText),
                    'is_correct' => $optionIndex === $correctIndex,
                ];

                if ($optionIndex === $correctIndex) {
                    $question['correct_label'] = $label;
                }
            }

            $question['question_text'] = $validated['question_text'];
            $question['options']       = $options;
        } else {
            $validated = $request->validate([
                'question_text'      => ['required', 'string'],
                'grading_guidelines' => ['nullable', 'string'],
            ]);

            $question['question_text']      = $validated['question_text'];
            $question['grading_guidelines'] = trim((string) ($validated['grading_guidelines'] ?? '')) ?: null;
        }

        $preview['questions'][$index] = $question;
        $preview['questions'] = $weightBalancer->withBalancedWeights($quiz, $preview['questions']);

        session()->put('word_import_preview', $preview);

        return redirect()
            ->route('guru.quizzes.questions.import.preview.show', $quiz)
            ->with('success', 'Butir soal pada pratinjau berhasil diperbarui.');
    }

    public function importPreviewDestroy(Request $request, Quiz $quiz, int $index, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $token = $request->validate([
            'token' => ['required', 'string'],
        ])['token'];

        $preview = $this->activePreview($quiz, $token);

        if ($preview === null || ! isset($preview['questions'][$index])) {
            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Sesi pratinjau sudah tidak berlaku. Silakan unggah ulang file Word.');
        }

        array_splice($preview['questions'], $index, 1);

        if ($preview['questions'] === []) {
            session()->forget('word_import_preview');

            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Semua soal pada pratinjau dihapus. Silakan unggah ulang file Word.');
        }

        $preview['questions'] = array_values($preview['questions']);

        foreach ($preview['questions'] as $questionIndex => &$question) {
            $question['number'] = $questionIndex + 1;
        }

        unset($question);

        $preview['questions'] = $weightBalancer->withBalancedWeights($quiz, $preview['questions']);

        session()->put('word_import_preview', $preview);

        return redirect()
            ->route('guru.quizzes.questions.import.preview.show', $quiz)
            ->with('success', 'Butir soal berhasil dihapus dari pratinjau import.');
    }

    public function importConfirm(Request $request, Quiz $quiz, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($this->quizHasAttempts($quiz)) {
            return $this->structuralChangeGuard($quiz);
        }

        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $preview = session()->get('word_import_preview');

        if (! is_array($preview)
            || ($preview['token'] ?? null) !== $validated['token']
            || (int) ($preview['quiz_id'] ?? 0) !== $quiz->id
            || empty($preview['questions'])
        ) {
            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Sesi pratinjau sudah tidak berlaku. Silakan unggah ulang file Word.');
        }

        if ((int) ($preview['created_at'] ?? 0) < now()->subHour()->timestamp) {
            session()->forget('word_import_preview');

            return redirect()
                ->route('guru.quizzes.questions.import', $quiz)
                ->with('error', 'Sesi pratinjau sudah kedaluwarsa. Silakan unggah ulang file Word.');
        }

        $importResult = DB::transaction(function () use ($quiz, $preview, $weightBalancer) {
            Quiz::query()->whereKey($quiz->id)->lockForUpdate()->firstOrFail();

            $knownQuestionKeys = [];
            foreach ($quiz->questions()->lockForUpdate()->get(['type', 'question_text']) as $existingQuestion) {
                $knownQuestionKeys[$this->importQuestionKey($existingQuestion->type, $existingQuestion->question_text)] = true;
            }

            $imported = 0;
            $skipped = 0;

            foreach ($preview['questions'] as $data) {
                $type = ($data['type'] ?? null) === 'multiple_choice' ? 'multiple_choice' : 'essay';
                $key = $this->importQuestionKey($type, $data['question_text']);

                if (isset($knownQuestionKeys[$key])) {
                    $skipped++;

                    continue;
                }

                $question = Question::create([
                    'quiz_id'            => $quiz->id,
                    'type'               => $type,
                    'question_text'      => $data['question_text'],
                    'image_path'         => $data['image_path'] ?? null,
                    'score_weight'       => $data['score_weight'] ?? WordQuestionImporter::DEFAULT_SCORE,
                    'grading_guidelines' => $type === 'essay' ? ($data['grading_guidelines'] ?? null) : null,
                ]);

                if ($type === 'multiple_choice') {
                    foreach ($data['options'] as $option) {
                        QuestionOption::create([
                            'question_id'  => $question->id,
                            'option_label' => strtoupper($option['label']),
                            'option_text'  => $option['text'],
                            'is_correct'   => (bool) ($option['is_correct'] ?? false),
                        ]);
                    }
                }

                $knownQuestionKeys[$key] = true;
                $imported++;
            }

            if ($imported > 0) {
                $weightBalancer->rebalance($quiz);
            }

            return compact('imported', 'skipped');
        });

        $filename = $preview['filename'] ?? 'file Word';
        $skipped = (int) ($preview['duplicate_count'] ?? 0) + $importResult['skipped'];
        session()->forget('word_import_preview');

        if ($importResult['imported'] === 0) {
            $message = "Tidak ada soal baru diimpor; {$skipped} soal yang sama sudah ada di kuis dan dilewati.";
        } elseif ($skipped > 0) {
            $message = "{$importResult['imported']} soal baru berhasil diimpor dari \"{$filename}\"; {$skipped} soal yang sama dilewati.";
        } else {
            $message = "{$importResult['imported']} soal berhasil diimpor dari \"{$filename}\".";
        }

        return redirect()
            ->route('guru.quizzes.show', $quiz)
            ->with('success', $message);
    }

    public function downloadTemplate(Quiz $quiz, WordQuestionTemplate $template): Response
    {
        $this->authorizeQuiz($quiz);
        $quiz->loadMissing(['subject', 'schoolClass']);

        $binary = $template->build($quiz);
        $slug = Str::slug($quiz->title) ?: 'kuis';
        $filename = "Template-Import-Soal-{$slug}.docx";

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length'      => (string) strlen($binary),
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function bulkEdit(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $questions = $quiz->questions()->with('options')->orderBy('id')->get();

        return view('guru.quizzes.questions.bulk-edit', compact('quiz', 'questions'));
    }

    public function bulkUpdate(Request $request, Quiz $quiz, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $validated = $request->validate([
            'questions'                        => ['required', 'array'],
            'questions.*.question_text'        => ['required', 'string'],
            'questions.*.options'              => ['sometimes', 'array', 'min:2'],
            'questions.*.options.*'            => ['required', 'string'],
            'questions.*.correct_option_index' => ['nullable', 'integer'],
            'questions.*.grading_guidelines'   => ['nullable', 'string'],
        ]);

        $questions = $quiz->questions()->with('options')->orderBy('id')->get()->keyBy('id');
        $structuralLocked = $this->quizHasAttempts($quiz);

        foreach ($validated['questions'] as $questionId => $data) {
            $question = $questions->get((int) $questionId);

            if ($question === null || ! $question->isMultipleChoice()) {
                continue;
            }

            $optionValues = array_values($data['options'] ?? []);
            $correctIndex = (int) ($data['correct_option_index'] ?? 0);

            if (count($optionValues) < 2) {
                return back()->withInput()->withErrors([
                    'questions' => 'Setiap soal pilihan ganda harus memiliki minimal 2 pilihan jawaban.',
                ]);
            }

            if (! $this->isValidCorrectIndex($optionValues, $correctIndex)) {
                return back()->withInput()->withErrors([
                    'questions' => 'Kunci jawaban setiap soal pilihan ganda harus menunjuk salah satu pilihan yang tersedia.',
                ]);
            }

            if ($structuralLocked && ! $this->optionsMatchCurrent($question, $optionValues, $correctIndex)) {
                return back()->withInput()->withErrors([
                    'questions' => 'Pilihan jawaban atau kunci soal tidak dapat diubah karena kuis sudah memiliki riwayat pengerjaan siswa. Anda masih dapat memperbaiki teks soal.',
                ]);
            }
        }

        DB::transaction(function () use ($quiz, $validated, $questions, $weightBalancer, $structuralLocked) {
            $labels = ['A', 'B', 'C', 'D', 'E', 'F'];

            foreach ($validated['questions'] as $questionId => $data) {
                $question = $questions->get((int) $questionId);

                if ($question === null) {
                    continue;
                }

                $question->update([
                    'question_text' => $data['question_text'],
                ]);

                if ($question->isMultipleChoice()) {
                    if ($structuralLocked) {
                        continue;
                    }

                    $question->options()->delete();

                    $correctIndex = (int) ($data['correct_option_index'] ?? 0);

                    foreach (array_values($data['options'] ?? []) as $optionIndex => $optionText) {
                        QuestionOption::create([
                            'question_id'  => $question->id,
                            'option_label' => $labels[$optionIndex] ?? chr(65 + $optionIndex),
                            'option_text'  => trim($optionText),
                            'is_correct'   => $optionIndex === $correctIndex,
                        ]);
                    }
                } else {
                    $question->update([
                        'grading_guidelines' => trim((string) ($data['grading_guidelines'] ?? '')) ?: null,
                    ]);
                }
            }

            if (! $structuralLocked) {
                $weightBalancer->rebalance($quiz);
            }
        });

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Semua perubahan butir soal berhasil disimpan.');
    }

    public function edit(Question $question): View
    {
        $this->authorizeQuiz($question->quiz);

        $question->load('options');
        $quiz = $question->quiz;

        return view('guru.quizzes.questions.edit', compact('question', 'quiz'));
    }

    public function update(Request $request, Question $question, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $quiz = $question->quiz;
        $this->authorizeQuiz($quiz);

        if ($request->hasFile('question_image')) {
            $request->validate([
                'question_image' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:3072'],
            ], [
                'question_image.image' => 'File harus berupa gambar.',
                'question_image.max'   => 'Ukuran gambar maksimal 3 MB.',
            ]);

            if ($question->image_path && Storage::disk('public')->exists($question->image_path)) {
                Storage::disk('public')->delete($question->image_path);
            }
            $question->image_path = $request->file('question_image')->store('questions', 'public');
        } elseif ($request->boolean('remove_image')) {
            if ($question->image_path && Storage::disk('public')->exists($question->image_path)) {
                Storage::disk('public')->delete($question->image_path);
            }
            $question->image_path = null;
        }

        if ($question->isMultipleChoice()) {
            $validated = $request->validate([
                'question_text'        => ['required', 'string'],
                'topic'                => ['nullable', 'string', 'max:120'],
                'difficulty'           => ['nullable', 'in:easy,medium,hard'],
                'options'              => ['required', 'array', 'min:2'],
                'options.*'            => ['nullable', 'string'],
                'correct_option_index' => ['required', 'integer', 'min:0'],
            ]);

            $normalized = $this->normalizeManualOptions($validated['options'], $validated['correct_option_index']);

            if (isset($normalized['error'])) {
                return back()->withInput()->withErrors([
                    $normalized['error'] => $normalized['error'] === 'options'
                        ? 'Isi minimal 2 pilihan jawaban.'
                        : 'Kunci jawaban harus menunjuk salah satu pilihan jawaban yang tersedia.',
                ]);
            }

            $optionValues = $normalized['options'];
            $correctIndex = $normalized['correct_index'];

            $structuralLocked = $this->quizHasAttempts($quiz);

            if ($structuralLocked && ! $this->optionsMatchCurrent($question, $optionValues, $correctIndex)) {
                return back()->withInput()->withErrors([
                    'question_text' => 'Pilihan jawaban atau kunci soal tidak dapat diubah karena kuis sudah memiliki riwayat pengerjaan siswa. Anda masih dapat memperbaiki teks soal.',
                ]);
            }

            DB::transaction(function () use ($question, $validated, $optionValues, $correctIndex, $structuralLocked) {
                $question->question_text = $validated['question_text'];
                $question->topic = $validated['topic'] ?? null;
                $question->difficulty = $validated['difficulty'] ?? null;
                $question->save();

                if ($structuralLocked) {
                    return;
                }

                // Reset and recreate options
                $question->options()->delete();
                $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                foreach ($optionValues as $idx => $optText) {
                    QuestionOption::create([
                        'question_id'  => $question->id,
                        'option_label' => $labels[$idx] ?? chr(65 + $idx),
                        'option_text'  => $optText,
                        'is_correct'   => $correctIndex === (int) $idx,
                    ]);
                }
            });
        } else {
            $validated = $request->validate([
                'question_text'      => ['required', 'string'],
                'topic'              => ['nullable', 'string', 'max:120'],
                'difficulty'         => ['nullable', 'in:easy,medium,hard'],
                'grading_guidelines' => ['nullable', 'string'],
                'rubric'             => ['nullable', 'array', 'max:20'],
                'rubric.*.criterion' => ['nullable', 'string', 'max:200'],
                'rubric.*.points'    => ['nullable', 'numeric', 'min:0', 'max:1000'],
            ]);

            $question->question_text = $validated['question_text'];
            $question->topic = $validated['topic'] ?? null;
            $question->difficulty = $validated['difficulty'] ?? null;
            $question->grading_guidelines = $validated['grading_guidelines'] ?? null;
            $question->rubric = $this->normalizeRubric($validated['rubric'] ?? []);
            $question->save();
        }

        if (! $this->quizHasAttempts($quiz)) {
            $weightBalancer->rebalance($quiz);
        }

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Butir soal berhasil diperbarui.');
    }

    public function destroy(Question $question, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $quiz = $question->quiz;
        $this->authorizeQuiz($quiz);

        if ($this->quizHasAttempts($quiz)) {
            return back()->with('error', 'Soal tidak dapat dihapus karena kuis sudah memiliki riwayat pengerjaan siswa. Nilai historis harus tetap utuh.');
        }

        if ($question->image_path && Storage::disk('public')->exists($question->image_path)) {
            Storage::disk('public')->delete($question->image_path);
        }

        DB::transaction(function () use ($question, $quiz, $weightBalancer) {
            $question->delete();
            $weightBalancer->rebalance($quiz);
        });

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Soal berhasil dihapus.');
    }

    private function previewViewData(Quiz $quiz, array $preview): array
    {
        $questions = $preview['questions'];

        $importedMc = collect($questions)->where('type', 'multiple_choice')->count();
        $importedEssay = collect($questions)->where('type', 'essay')->count();

        return [
            'quiz'       => $quiz,
            'questions'  => $questions,
            'token'      => $preview['token'],
            'filename'   => $preview['filename'] ?? 'file Word',
            'duplicateCount' => (int) ($preview['duplicate_count'] ?? 0),
            'mcTotal'    => $quiz->questions()->where('type', 'multiple_choice')->count() + $importedMc,
            'essayTotal' => $quiz->questions()->where('type', 'essay')->count() + $importedEssay,
        ];
    }

    private function importQuestionKey(string $type, string $questionText): string
    {
        $text = str_replace("\xC2\xA0", ' ', trim($questionText));
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return $type . "\0" . mb_strtolower($text, 'UTF-8');
    }

    /**
     * Rapikan rubrik esai: buang kriteria kosong dan pastikan poin numerik.
     */
    private function normalizeRubric(array $rows): ?array
    {
        $rubric = collect($rows)
            ->map(fn ($row) => [
                'criterion' => trim((string) ($row['criterion'] ?? '')),
                'points' => round((float) ($row['points'] ?? 0), 2),
            ])
            ->filter(fn (array $row) => $row['criterion'] !== '')
            ->values()
            ->all();

        return $rubric === [] ? null : $rubric;
    }

    /**
     * Rapikan opsi input manual: buang baris kosong (mis. E belum diisi) dan
     * sesuaikan ulang indeks kunci jawaban setelah opsi dipadatkan.
     *
     * @param  array<int, mixed>  $options
     * @return array{options: array<int, string>, correct_index: int}|array{error: string}
     */
    private function normalizeManualOptions(array $options, mixed $correctIndex): array
    {
        $submitted = array_values(array_map(fn ($value) => trim((string) $value), $options));
        $correctIndex = is_numeric($correctIndex) ? (int) $correctIndex : -1;

        if (! array_key_exists($correctIndex, $submitted) || $submitted[$correctIndex] === '') {
            return ['error' => 'correct_option_index'];
        }

        $optionValues = [];
        $normalizedCorrectIndex = null;

        foreach ($submitted as $index => $text) {
            if ($text === '') {
                continue;
            }

            if ($index === $correctIndex) {
                $normalizedCorrectIndex = count($optionValues);
            }

            $optionValues[] = $text;
        }

        if ($normalizedCorrectIndex === null || count($optionValues) < 2) {
            return ['error' => 'options'];
        }

        return [
            'options' => $optionValues,
            'correct_index' => $normalizedCorrectIndex,
        ];
    }

    /**
     * Pastikan indeks kunci jawaban menunjuk salah satu opsi yang benar-benar ada.
     *
     * @param  array<int, string>  $options
     */
    private function isValidCorrectIndex(array $options, mixed $index): bool
    {
        if (! is_numeric($index)) {
            return false;
        }

        $index = (int) $index;

        return $index >= 0 && $index < count($options);
    }

    private function activePreview(Quiz $quiz, ?string $token = null): ?array
    {
        $preview = session()->get('word_import_preview');

        if (! is_array($preview)
            || (int) ($preview['quiz_id'] ?? 0) !== $quiz->id
            || empty($preview['questions'])
            || ($token !== null && ($preview['token'] ?? null) !== $token)
        ) {
            return null;
        }

        if ((int) ($preview['created_at'] ?? 0) < now()->subHour()->timestamp) {
            session()->forget('word_import_preview');

            return null;
        }

        return $preview;
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        if (Auth::user()->role === 'admin') {
            return;
        }

        if ($quiz->teacher_id !== Auth::id()) {
            abort(403, 'Akses Ditolak: Anda bukan pemilik kuis ini.');
        }
    }

    /**
     * Kuis yang sudah pernah dikerjakan memiliki nilai historis. Perubahan
     * struktural (menambah/menghapus soal, mengganti opsi, atau mengubah bobot)
     * dapat mengubah nilai lama saat dihitung ulang, jadi dikunci.
     */
    private function quizHasAttempts(Quiz $quiz): bool
    {
        return $quiz->attempts()->exists();
    }

    private function structuralChangeGuard(Quiz $quiz): RedirectResponse
    {
        return redirect()
            ->route('guru.quizzes.show', $quiz)
            ->with('error', "Kuis '{$quiz->title}' sudah memiliki riwayat pengerjaan siswa. Soal tidak dapat ditambah, diimpor, atau diubah strukturnya agar nilai historis tetap utuh.");
    }

    /**
     * @param  array<int, string>  $optionValues
     */
    private function optionsMatchCurrent(Question $question, array $optionValues, int $correctIndex): bool
    {
        $currentOptions = $question->options()
            ->orderBy('id')
            ->pluck('option_text')
            ->map(fn ($text) => trim((string) $text))
            ->all();

        $newOptions = array_map(fn ($text) => trim((string) $text), array_values($optionValues));

        if ($currentOptions !== $newOptions) {
            return false;
        }

        $currentCorrectIndex = $question->options()
            ->orderBy('id')
            ->get()
            ->search(fn ($option) => (bool) $option->is_correct);

        return $currentCorrectIndex === $correctIndex;
    }
}

