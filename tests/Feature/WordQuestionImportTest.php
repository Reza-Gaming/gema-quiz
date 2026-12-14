<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\DocxFile;
use App\Services\WordQuestionImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WordQuestionImportTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $class = SchoolClass::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027']);
        $subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web dan Perangkat Bergerak']);

        $this->guru = User::create([
            'name'      => 'Guru Penguji',
            'username'  => 'guru-penguji',
            'email'     => 'guru@penguji.test',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $this->quiz = Quiz::create([
            'teacher_id'       => $this->guru->id,
            'subject_id'       => $subject->id,
            'class_id'         => $class->id,
            'title'            => 'Kuis Import Word',
            'start_time'       => now()->subHour(),
            'end_time'         => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc'        => 50,
            'weight_essay'     => 50,
            'status'           => 'draft',
        ]);
    }

    public function test_guru_can_download_word_template(): void
    {
        $response = $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.import.template', $this->quiz));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $template = $response->baseResponse->getContent();
        $this->assertStringStartsWith('PK', $template);

        $tempPath = tempnam(sys_get_temp_dir(), 'word-template-');
        file_put_contents($tempPath, $template);

        try {
            $documentXml = DocxFile::readEntry($tempPath, 'word/document.xml');
            $this->assertNotNull($documentXml);
            $this->assertStringContainsString('1. Ibu kota Indonesia adalah ...', $documentXml);
            $this->assertStringContainsString('2. Jelaskan proses fotosintesis.', $documentXml);
            $this->assertStringNotContainsString('Template Import Soal', $documentXml);
            $this->assertStringNotContainsString('Tulis soal dengan nomor urut', $documentXml);

            $result = (new WordQuestionImporter())->parse($tempPath);
        } finally {
            @unlink($tempPath);
        }

        $this->assertSame([], $result['errors']);
        $this->assertCount(2, $result['questions']);

        $this->assertSame('multiple_choice', $result['questions'][0]['type']);
        $this->assertSame('Ibu kota Indonesia adalah ...', $result['questions'][0]['question_text']);
        $this->assertSame('B', $result['questions'][0]['correct_label']);
        $this->assertSame(WordQuestionImporter::DEFAULT_SCORE, $result['questions'][0]['score_weight']);
        $this->assertSame('essay', $result['questions'][1]['type']);
        $this->assertSame('Jelaskan proses fotosintesis.', $result['questions'][1]['question_text']);
        $this->assertSame(WordQuestionImporter::DEFAULT_SCORE, $result['questions'][1]['score_weight']);
    }

    public function test_guru_can_preview_and_import_questions_from_word(): void
    {
        $file = $this->wordFile([
            '1. Simbol variabel PHP adalah?',
            'A. #',
            'B. @',
            'C. $',
            'D. &',
            'Jawaban C',
            '2. Jelaskan perbedaan GET dan POST.',
        ]);

        $preview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $preview->assertOk();
        $preview->assertViewIs('guru.quizzes.questions.import-preview');
        $preview->assertViewHas('questions', fn ($questions) => count($questions) === 2
            && (float) $questions[0]['score_weight'] === 50.0
            && (float) $questions[1]['score_weight'] === 50.0);

        $token = $preview->viewData('token');

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $token]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $this->assertDatabaseCount('questions', 2);

        $mc = Question::where('quiz_id', $this->quiz->id)->where('type', 'multiple_choice')->firstOrFail();
        $this->assertSame('Simbol variabel PHP adalah?', $mc->question_text);
        $this->assertSame('$', $mc->correctOption->option_text);
        $this->assertSame(50.0, (float) $mc->score_weight);

        $essay = Question::where('quiz_id', $this->quiz->id)->where('type', 'essay')->firstOrFail();
        $this->assertSame('Jelaskan perbedaan GET dan POST.', $essay->question_text);
        $this->assertSame(50.0, (float) $essay->score_weight);
        $this->assertNull($essay->grading_guidelines);
    }

    public function test_reimport_skips_existing_questions_and_imports_new_essay_questions(): void
    {
        $firstFile = $this->wordFile([
            '1. Simbol variabel PHP adalah?',
            'A. #',
            'B. @',
            'C. $',
            'D. &',
            'Jawaban C',
        ]);

        $firstPreview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $firstFile]
        );

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $firstPreview->viewData('token')]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $updatedFile = $this->wordFile([
            '1. simbol  variabel PHP adalah?',
            'A. #',
            'B. @',
            'C. $',
            'D. &',
            'Jawaban C',
            '2. Jelaskan perbedaan GET dan POST.',
        ]);

        $secondPreview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $updatedFile]
        );

        $secondPreview->assertOk()
            ->assertViewHas('duplicateCount', 1)
            ->assertViewHas('questions', fn ($questions) => count($questions) === 1
                && $questions[0]['type'] === 'essay');

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $secondPreview->viewData('token')]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz))
            ->assertSessionHas('success', '1 soal baru berhasil diimpor dari "soal.docx"; 1 soal yang sama dilewati.');

        $this->assertDatabaseCount('questions', 2);
        $this->assertSame(1, Question::where('quiz_id', $this->quiz->id)->where('type', 'multiple_choice')->count());
        $this->assertSame(1, Question::where('quiz_id', $this->quiz->id)->where('type', 'essay')->count());

        $allExistingFile = $this->wordFile([
            '1. Simbol variabel PHP adalah?',
            'A. #',
            'B. @',
            'C. $',
            'D. &',
            'Jawaban C',
            '2. Jelaskan perbedaan GET dan POST.',
        ]);

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $allExistingFile]
        )->assertRedirect(route('guru.quizzes.questions.import', $this->quiz))
            ->assertSessionHas('error', 'Semua soal dalam file sudah ada di kuis. Tidak ada soal baru untuk diimpor.');

        $this->assertDatabaseCount('questions', 2);
    }

    public function test_guru_can_edit_and_delete_questions_directly_in_import_preview(): void
    {
        $file = $this->wordFile([
            '1. Ibu kota Indonesia adalah ...',
            'A. Bandung',
            'B. Jakarta',
            'C. Surabaya',
            'Jawaban B',
            '2. Jelaskan proses fotosintesis.',
        ]);

        $preview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $preview->assertOk();
        $token = $preview->viewData('token');

        // Edit soal PG langsung dari halaman pratinjau.
        $this->actingAs($this->guru)->put(
            route('guru.quizzes.questions.import.preview.update', [$this->quiz, 0]),
            [
                'token'                => $token,
                'question_text'        => 'Ibu kota Indonesia sekarang adalah ...',
                'options'              => ['Bandung', 'Jakarta', 'Surabaya'],
                'correct_option_index' => 2,
            ]
        )->assertRedirect(route('guru.quizzes.questions.import.preview.show', $this->quiz))
            ->assertSessionHas('success');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.import.preview.show', $this->quiz))
            ->assertOk()
            ->assertSee('Ibu kota Indonesia sekarang adalah ...')
            ->assertSee('Surabaya');

        // Hapus soal esai dari daftar pratinjau.
        $this->actingAs($this->guru)->delete(
            route('guru.quizzes.questions.import.preview.destroy', [$this->quiz, 1]),
            ['token' => $token]
        )->assertRedirect(route('guru.quizzes.questions.import.preview.show', $this->quiz))
            ->assertSessionHas('success');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.import.preview.show', $this->quiz))
            ->assertOk()
            ->assertDontSee('Jelaskan proses fotosintesis.');

        // Hasil akhir yang diimpor harus mengikuti perubahan pada pratinjau.
        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $token]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $this->assertDatabaseCount('questions', 1);

        $question = Question::where('quiz_id', $this->quiz->id)->firstOrFail();
        $this->assertSame('Ibu kota Indonesia sekarang adalah ...', $question->question_text);
        $this->assertSame('Surabaya', $question->correctOption->option_text);
        // Hanya soal PG yang akhirnya diimpor, jadi bobotnya otomatis 100%.
        $this->assertSame(100.0, (float) $question->score_weight);
        $this->assertDatabaseHas('quizzes', [
            'id' => $this->quiz->id,
            'weight_mc' => 100,
            'weight_essay' => 0,
        ]);
    }

    public function test_guru_can_edit_all_preview_questions_at_once(): void
    {
        $file = $this->wordFile([
            '1. Ibu kota Indonesia adalah ...',
            'A. Bandung',
            'B. Jakarta',
            'C. Surabaya',
            'D. Medan',
            'Jawaban B',
            '2. Jelaskan proses fotosintesis.',
        ]);

        $preview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $token = $preview->viewData('token');

        $this->actingAs($this->guru)->put(
            route('guru.quizzes.questions.import.preview.bulk', $this->quiz),
            [
                'token'     => $token,
                'questions' => [
                    [
                        'question_text'        => 'Ibu kota Indonesia sekarang adalah ...',
                        'options'              => ['Bandung', 'Jakarta', 'Surabaya', 'Medan'],
                        'correct_option_index' => 3,
                    ],
                    [
                        'question_text'      => 'Jelaskan proses fotosintesis pada tumbuhan.',
                        'grading_guidelines' => 'Sebutkan tahap terang dan gelap.',
                    ],
                ],
            ]
        )->assertRedirect(route('guru.quizzes.questions.import.preview.show', $this->quiz))
            ->assertSessionHas('success');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.import.preview.show', $this->quiz))
            ->assertOk()
            ->assertSee('Ibu kota Indonesia sekarang adalah ...')
            ->assertSee('Jelaskan proses fotosintesis pada tumbuhan.')
            ->assertSee('Sebutkan tahap terang dan gelap.');

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $token]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $this->assertDatabaseCount('questions', 2);

        $mc = Question::where('quiz_id', $this->quiz->id)->where('type', 'multiple_choice')->firstOrFail();
        $this->assertSame('Ibu kota Indonesia sekarang adalah ...', $mc->question_text);
        $this->assertSame('Medan', $mc->correctOption->option_text);

        $essay = Question::where('quiz_id', $this->quiz->id)->where('type', 'essay')->firstOrFail();
        $this->assertSame('Jelaskan proses fotosintesis pada tumbuhan.', $essay->question_text);
        $this->assertSame('Sebutkan tahap terang dan gelap.', $essay->grading_guidelines);
    }

    public function test_imported_question_can_be_edited_and_deleted_from_quiz_detail_page(): void
    {
        $file = $this->wordFile([
            '1. Simbol variabel PHP adalah?',
            'A. #',
            'B. $',
            'Jawaban B',
        ]);

        $preview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $preview->viewData('token')]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $question = Question::where('quiz_id', $this->quiz->id)->firstOrFail();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $this->quiz))
            ->assertOk()
            ->assertSee(route('guru.questions.edit', $question), false)
            ->assertSee(route('guru.questions.destroy', $question), false);

        $this->actingAs($this->guru)->delete(route('guru.questions.destroy', $question))
            ->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_guru_can_edit_all_imported_questions_from_bulk_edit_page(): void
    {
        $file = $this->wordFile([
            '1. Ibu kota Indonesia adalah ...',
            'A. Bandung',
            'B. Jakarta',
            'Jawaban B',
            '2. Jelaskan proses fotosintesis.',
        ]);

        $preview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $preview->viewData('token')]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $mc = Question::where('quiz_id', $this->quiz->id)->where('type', 'multiple_choice')->firstOrFail();
        $essay = Question::where('quiz_id', $this->quiz->id)->where('type', 'essay')->firstOrFail();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.bulk-edit', $this->quiz))
            ->assertOk()
            ->assertSee('Edit Semua Butir Soal')
            ->assertSee('Ibu kota Indonesia adalah ...')
            ->assertSee('Jelaskan proses fotosintesis.');

        $this->actingAs($this->guru)->put(
            route('guru.quizzes.questions.bulk-update', $this->quiz),
            [
                'questions' => [
                    $mc->id => [
                        'question_text'        => 'Ibu kota Indonesia sekarang adalah ...',
                        'options'              => ['Bandung', 'Jakarta', 'Surabaya'],
                        'correct_option_index' => 2,
                    ],
                    $essay->id => [
                        'question_text'      => 'Jelaskan proses fotosintesis pada tumbuhan.',
                        'grading_guidelines' => 'Sebutkan tahap terang dan gelap.',
                    ],
                ],
            ]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz))
            ->assertSessionHas('success');

        $mc->refresh();
        $this->assertSame('Ibu kota Indonesia sekarang adalah ...', $mc->question_text);
        $this->assertSame('Surabaya', $mc->correctOption->option_text);
        $this->assertCount(3, $mc->options);

        $essay->refresh();
        $this->assertSame('Jelaskan proses fotosintesis pada tumbuhan.', $essay->question_text);
        $this->assertSame('Sebutkan tahap terang dan gelap.', $essay->grading_guidelines);
    }

    public function test_imported_question_weights_follow_quiz_weight_split(): void
    {
        $this->quiz->update(['weight_mc' => 60, 'weight_essay' => 40]);

        $file = $this->wordFile([
            '1. Soal PG pertama?',
            'A. Satu',
            'B. Dua',
            'Jawaban A',
            '2. Soal PG kedua?',
            'A. Satu',
            'B. Dua',
            'Jawaban B',
            '3. Soal PG ketiga?',
            'A. Satu',
            'B. Dua',
            'Jawaban A',
            '4. Jelaskan esai pertama.',
            '5. Jelaskan esai kedua.',
        ]);

        $preview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $preview->assertOk();
        $preview->assertViewHas('questions', fn ($questions) => collect($questions)
            ->where('type', 'multiple_choice')
            ->every(fn ($question) => (float) $question['score_weight'] === 20.0)
            && collect($questions)
                ->where('type', 'essay')
                ->every(fn ($question) => (float) $question['score_weight'] === 20.0));

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $preview->viewData('token')]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $questions = Question::where('quiz_id', $this->quiz->id)->get();

        $this->assertSame(5, $questions->count());
        $this->assertSame(60.0, (float) $questions->where('type', 'multiple_choice')->sum('score_weight'));
        $this->assertSame(40.0, (float) $questions->where('type', 'essay')->sum('score_weight'));
        $this->assertSame(100.0, (float) $questions->sum('score_weight'));
    }

    public function test_import_rebalances_existing_questions_to_quiz_weights(): void
    {
        $this->quiz->update(['weight_mc' => 60, 'weight_essay' => 40]);

        $existing = Question::create([
            'quiz_id'       => $this->quiz->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Soal PG lama',
            'score_weight'  => 99,
        ]);

        $file = $this->wordFile([
            '1. Soal PG baru?',
            'A. Satu',
            'B. Dua',
            'Jawaban A',
            '2. Jelaskan esai baru.',
        ]);

        $preview = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.confirm', $this->quiz),
            ['token' => $preview->viewData('token')]
        )->assertRedirect(route('guru.quizzes.show', $this->quiz));

        $this->assertSame(30.0, (float) $existing->fresh()->score_weight);
        $this->assertSame(30.0, (float) Question::where('quiz_id', $this->quiz->id)
            ->where('type', 'multiple_choice')
            ->where('id', '!=', $existing->id)
            ->value('score_weight'));
        $this->assertSame(40.0, (float) Question::where('quiz_id', $this->quiz->id)
            ->where('type', 'essay')
            ->value('score_weight'));
    }

    public function test_question_type_is_detected_from_options(): void
    {
        $file = $this->wordFile([
            '1. Ibu kota Indonesia adalah ...',
            'A. Bandung',
            'B. Jakarta',
            'C. Surabaya',
            'D. Medan',
            'Jawaban B',
            '2. Jelaskan proses fotosintesis.',
        ]);

        $result = $this->parseWordFile($file);

        $this->assertSame([], $result['errors']);
        $this->assertCount(2, $result['questions']);

        $this->assertSame('multiple_choice', $result['questions'][0]['type']);
        $this->assertSame('B', $result['questions'][0]['correct_label']);
        $this->assertSame('essay', $result['questions'][1]['type']);
        $this->assertSame([], $result['questions'][1]['options']);
    }

    public function test_legacy_keywords_are_still_supported(): void
    {
        $file = $this->wordFile([
            'SOAL 1',
            'Tipe: PG',
            'Bobot: 25',
            'Pertanyaan: Ibu kota Indonesia adalah?',
            'A. Bandung',
            'B. Jakarta',
            'Kunci: B',
            'SOAL 2',
            'Tipe: Esai',
            'Bobot: 15',
            'Pertanyaan: Jelaskan perbedaan GET dan POST.',
            'Panduan: GET di URL, POST di body.',
        ]);

        $result = $this->parseWordFile($file);

        $this->assertSame([], $result['errors']);
        $this->assertSame('multiple_choice', $result['questions'][0]['type']);
        $this->assertSame(25.0, $result['questions'][0]['score_weight']);
        $this->assertSame('essay', $result['questions'][1]['type']);
        $this->assertSame(15.0, $result['questions'][1]['score_weight']);
        $this->assertSame('GET di URL, POST di body.', $result['questions'][1]['grading_guidelines']);
    }

    public function test_import_shows_error_when_answer_key_is_missing(): void
    {
        $file = $this->wordFile([
            '1. Ibu kota Indonesia adalah?',
            'A. Bandung',
            'B. Jakarta',
        ]);

        $response = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $response->assertRedirect(route('guru.quizzes.questions.import', $this->quiz));
        $response->assertSessionHas('import_errors');
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_import_rejects_non_docx_file(): void
    {
        $file = UploadedFile::fake()->createWithContent('soal.doc', 'bukan file word');

        $response = $this->actingAs($this->guru)->post(
            route('guru.quizzes.questions.import.preview', $this->quiz),
            ['file' => $file]
        );

        $response->assertRedirect(route('guru.quizzes.questions.import', $this->quiz));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('questions', 0);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function wordFile(array $lines): UploadedFile
    {
        $paragraphs = '';

        foreach ($lines as $line) {
            $paragraphs .= '<w:p><w:r><w:t xml:space="preserve">'
                . htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                . '</w:t></w:r></w:p>';
        }

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $paragraphs . '</w:body></w:document>';

        $binary = DocxFile::create(['word/document.xml' => $documentXml]);

        return UploadedFile::fake()->createWithContent('soal.docx', $binary);
    }

    private function writeTempFile(UploadedFile $file): string
    {
        $path = tempnam(sys_get_temp_dir(), 'word-import-');
        file_put_contents($path, $file->getContent());

        return $path;
    }

    /**
     * @return array{questions: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    private function parseWordFile(UploadedFile $file): array
    {
        $path = $this->writeTempFile($file);

        try {
            return (new WordQuestionImporter())->parse($path);
        } finally {
            @unlink($path);
        }
    }
}
