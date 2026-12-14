<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\QuizGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QuizExamSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private SchoolClass $class;

    private Subject $subject;

    private ClassSubject $classSubject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027']);
        $this->subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);

        $this->guru = User::create([
            'name' => 'Budi Guru',
            'username' => 'guru-pengaturan',
            'email' => 'guru-pengaturan@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->siswa = User::create([
            'name' => 'Ahmad Siswa',
            'username' => 'siswa-pengaturan',
            'email' => 'siswa-pengaturan@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        StudentClass::create(['student_id' => $this->siswa->id, 'class_id' => $this->class->id]);
        $this->classSubject = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => Semester::current()->id,
        ]);
    }

    public function test_new_quizzes_shuffle_answer_options_by_default(): void
    {
        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.store'), [
                'class_subject_id' => $this->classSubject->id,
                'title' => 'Kuis Acak Jawaban Default',
                'start_time' => now()->format('Y-m-d H:i:s'),
                'end_time' => now()->addHour()->format('Y-m-d H:i:s'),
                'duration_minutes' => 60,
            ])
            ->assertRedirect();

        $quiz = Quiz::where('title', 'Kuis Acak Jawaban Default')->firstOrFail();

        $this->assertTrue($quiz->shuffle_options);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Nonaktifkan Acak');
    }

    public function test_live_monitoring_button_is_disabled_for_draft_quizzes(): void
    {
        $quiz = $this->createQuiz(['status' => 'draft']);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Live Monitoring')
            ->assertSee('disabled aria-disabled="true"', false)
            ->assertDontSee(route('guru.quizzes.live', $quiz), false);
    }

    public function test_guru_can_toggle_result_visibility_and_shuffle_from_quiz_detail_page(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Pengaturan Ujian')
            ->assertSee('Live Monitoring')
            ->assertSee(route('guru.quizzes.live', $quiz), false)
            ->assertSee('Sembunyikan Nilai')
            ->assertSee('Nonaktifkan Acak')
            ->assertSee('aria-label="Sembunyikan Nilai"', false)
            ->assertSee('aria-label="Nonaktifkan Acak"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('h-6 w-11 shrink-0 cursor-pointer items-center rounded-full', false);

        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.settings', $quiz), ['show_result' => 0])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($quiz->fresh()->show_result);
        $this->assertTrue($quiz->fresh()->shuffle_questions);

        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.settings', $quiz), ['shuffle_questions' => 0])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($quiz->fresh()->shuffle_questions);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Tampilkan Nilai')
            ->assertSee('Aktifkan Acak')
            ->assertSee('aria-label="Tampilkan Nilai"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('bg-slate-300', false);
    }

    public function test_quiz_card_links_directly_to_its_settings_section(): void
    {
        $quiz = $this->createQuiz(['title' => 'Kuis dengan Pengaturan']);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index'))
            ->assertOk()
            ->assertSee('Pengaturan')
            ->assertSee(route('guru.quizzes.show', $quiz).'#pengaturan', false);
    }

    public function test_teacher_can_filter_quiz_cards_by_class_and_subject(): void
    {
        $otherClass = SchoolClass::create([
            'name' => 'XI RPL 2',
            'academic_year' => '2026/2027',
        ]);
        $otherSubject = Subject::create([
            'code' => 'MTK',
            'name' => 'Matematika',
        ]);

        $matchingQuiz = $this->createQuiz([
            'title' => 'Kuis Cocok',
            'class_id' => $otherClass->id,
            'subject_id' => $otherSubject->id,
        ]);
        $sameClassQuiz = $this->createQuiz([
            'title' => 'Kuis Kelas Sama',
            'class_id' => $otherClass->id,
        ]);
        $sameSubjectQuiz = $this->createQuiz([
            'title' => 'Kuis Mapel Sama',
            'subject_id' => $otherSubject->id,
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index', ['class_id' => $otherClass->id]))
            ->assertOk()
            ->assertSee($matchingQuiz->title)
            ->assertSee($sameClassQuiz->title)
            ->assertDontSee($sameSubjectQuiz->title);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index', ['subject_id' => $otherSubject->id]))
            ->assertOk()
            ->assertSee($matchingQuiz->title)
            ->assertSee($sameSubjectQuiz->title)
            ->assertDontSee($sameClassQuiz->title);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index', [
                'class_id' => $otherClass->id,
                'subject_id' => $otherSubject->id,
            ]))
            ->assertOk()
            ->assertSee($matchingQuiz->title)
            ->assertDontSee($sameClassQuiz->title)
            ->assertDontSee($sameSubjectQuiz->title);
    }

    public function test_quiz_card_can_publish_hidden_results(): void
    {
        $quiz = $this->createQuiz([
            'title' => 'Kuis dengan Nilai Tersembunyi',
            'show_result' => false,
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index'))
            ->assertOk()
            ->assertSee('Terbitkan nilai')
            ->assertSee(route('guru.quizzes.settings', $quiz), false);

        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.settings', $quiz), ['show_result' => 1])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($quiz->fresh()->show_result);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index'))
            ->assertOk()
            ->assertDontSee('Terbitkan nilai');
    }

    public function test_quiz_pages_do_not_repeat_the_same_actions(): void
    {
        $this->actingAs($this->guru);

        $emptyIndexHtml = $this->get(route('guru.quizzes.index'))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($emptyIndexHtml, 'href="'.route('guru.quizzes.create').'"'));

        $quiz = $this->createQuiz();
        $indexHtml = $this->get(route('guru.quizzes.index'))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($indexHtml, 'href="'.route('guru.quizzes.show', $quiz).'"'));

        $showHtml = $this->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($showHtml, 'href="'.route('guru.quizzes.questions.create', $quiz).'"'));
        $this->assertSame(1, substr_count($showHtml, 'href="'.route('guru.quizzes.questions.import', $quiz).'"'));
    }

    public function test_disabling_shuffle_keeps_questions_in_creation_order(): void
    {
        $quiz = $this->createQuiz(['shuffle_questions' => false]);

        $questionIds = [];
        foreach (['Soal Pertama' => 33, 'Soal Kedua' => 33, 'Soal Ketiga' => 34] as $text => $weight) {
            $question = Question::create([
                'quiz_id' => $quiz->id,
                'type' => 'multiple_choice',
                'question_text' => $text,
                'score_weight' => $weight,
            ]);
            $questionIds[] = $question->id;
        }

        $this->actingAs($this->siswa)
            ->post(route('siswa.quizzes.start', $quiz))
            ->assertRedirect();

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $this->siswa->id)
            ->firstOrFail();

        $this->assertSame(
            $questionIds,
            $attempt->attemptQuestions()->pluck('question_id')->all()
        );
    }

    public function test_hidden_result_is_not_shown_on_result_page_or_dashboard(): void
    {
        $quiz = $this->createQuiz(['show_result' => false]);

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 85,
            'essay_score' => 0,
            'final_score' => 85,
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.result', $attempt))
            ->assertOk()
            ->assertSee('Nilai Disembunyikan')
            ->assertDontSee('85.00');

        $this->actingAs($this->siswa)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Disembunyikan')
            ->assertDontSee('85.00');

        // Guru menampilkan nilai kembali, siswa bisa melihat nilainya.
        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.settings', $quiz), ['show_result' => 1])
            ->assertRedirect();

        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.result', $attempt))
            ->assertOk()
            ->assertSee('Nilai Akhir Ujian')
            ->assertSee('85');
    }

    public function test_submitted_quiz_is_removed_from_available_quizzes_but_in_progress_stays(): void
    {
        $submitted = $this->createQuiz(['title' => 'Kuis Sudah Dikumpulkan']);
        $inProgress = $this->createQuiz(['title' => 'Kuis Sedang Dikerjakan']);
        $untouched = $this->createQuiz(['title' => 'Kuis Belum Dikerjakan']);

        $base = [
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(10),
        ];

        QuizAttempt::create($base + [
            'quiz_id' => $submitted->id,
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 85,
            'essay_score' => 0,
            'final_score' => 85,
        ]);

        QuizAttempt::create($base + [
            'quiz_id' => $inProgress->id,
            'submitted_at' => null,
            'status' => 'in_progress',
        ]);

        $response = $this->actingAs($this->siswa)->get(route('siswa.dashboard'));
        $response->assertOk();

        $available = $response->viewData('availableQuizzes');

        $this->assertFalse($available->contains('id', $submitted->id));
        $this->assertTrue($available->contains('id', $inProgress->id));
        $this->assertTrue($available->contains('id', $untouched->id));
    }

    public function test_guru_can_set_exam_mode_violation_limit_and_option_shuffle(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Mode Ujian')
            ->assertSee('Open Book')
            ->assertSee('Close Book')
            ->assertSee('aria-label="Close Book. Ubah ke Open Book"', false)
            ->assertSee('Acak Pilihan Jawaban')
            ->assertSee('Batas Pelanggaran');

        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.settings', $quiz), [
                'require_fullscreen' => 0,
                'max_violations' => 3,
                'shuffle_options' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $quiz->refresh();
        $this->assertFalse($quiz->require_fullscreen);
        $this->assertSame(3, $quiz->max_violations);
        $this->assertTrue($quiz->shuffle_options);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Hanya Close Book')
            ->assertSee('Aktifkan Close Book untuk memakai auto-submit.')
            ->assertSee('Nonaktifkan Acak');

        // Saat Close Book, batas pelanggaran aktif kembali.
        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.settings', $quiz), ['require_fullscreen' => 1])
            ->assertRedirect();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Auto-submit 3x')
            ->assertSee('Isi 0 untuk menonaktifkan auto-submit.');
    }

    public function test_open_book_quiz_does_not_require_fullscreen_or_record_violations(): void
    {
        $quiz = $this->createQuiz(['require_fullscreen' => false], true);

        $this->actingAs($this->siswa)
            ->post(route('siswa.quizzes.start', $quiz))
            ->assertRedirect();

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $this->siswa->id)
            ->firstOrFail();

        $this->assertFalse($attempt->is_in_fullscreen);

        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.take', $attempt))
            ->assertOk()
            ->assertSee('requireFullscreen: false', false)
            ->assertSeeText('Kumpulkan Ujian');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.attempts.index', $quiz))
            ->assertOk()
            ->assertSee('Open Book')
            ->assertSee('Tidak dipantau')
            ->assertSee('Live Monitoring')
            ->assertDontSee('Live Monitoring Fullscreen');

        $this->actingAs($this->siswa)
            ->postJson(route('siswa.attempts.log-violation', $attempt), [
                'violation_type' => 'exit_fullscreen',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $attempt->refresh();
        $this->assertSame(0, $attempt->violation_count);
        $this->assertCount(0, $attempt->violations);
    }

    public function test_close_book_quiz_requires_fullscreen_and_records_violations(): void
    {
        $quiz = $this->createQuiz(['require_fullscreen' => true], true);

        $this->actingAs($this->siswa)
            ->post(route('siswa.quizzes.start', $quiz))
            ->assertRedirect();

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $this->siswa->id)
            ->firstOrFail();

        $this->assertTrue($attempt->is_in_fullscreen);

        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.take', $attempt))
            ->assertOk()
            ->assertSee('requireFullscreen: true', false);

        $this->actingAs($this->siswa)
            ->postJson(route('siswa.attempts.log-violation', $attempt), [
                'violation_type' => 'exit_fullscreen',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'submitted' => false,
            ]);

        $attempt->refresh();
        $this->assertSame(1, $attempt->violation_count);
        $this->assertCount(1, $attempt->violations);
    }

    public function test_quiz_auto_submits_when_violation_limit_is_reached(): void
    {
        $quiz = $this->createQuiz([
            'require_fullscreen' => true,
            'max_violations' => 2,
        ], true);

        $this->actingAs($this->siswa)
            ->post(route('siswa.quizzes.start', $quiz))
            ->assertRedirect();

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $this->siswa->id)
            ->firstOrFail();

        $this->actingAs($this->siswa)
            ->postJson(route('siswa.attempts.log-violation', $attempt), [
                'violation_type' => 'exit_fullscreen',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'submitted' => false,
            ]);

        $this->assertFalse($attempt->fresh()->isSubmitted());

        // Student-facing violation notices are hidden while monitoring remains active.
        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.take', $attempt))
            ->assertOk()
            ->assertDontSee('Peringatan terakhir')
            ->assertDontSee('Peringatan Terdeteksi')
            ->assertDontSee('Pelanggaran:');

        $response = $this->actingAs($this->siswa)
            ->postJson(route('siswa.attempts.log-violation', $attempt), [
                'violation_type' => 'exit_fullscreen',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'submitted' => true,
            ]);

        $this->assertStringContainsString(
            route('siswa.attempts.result', $attempt),
            $response->json('redirect_url')
        );

        $attempt->refresh();
        $this->assertTrue($attempt->isSubmitted());
        $this->assertSame(2, $attempt->violation_count);
        $this->assertCount(2, $attempt->violations);

        // Halaman hasil menjelaskan bahwa ujian dikumpulkan otomatis.
        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.result', $attempt))
            ->assertOk()
            ->assertSee('Ujian Dikumpulkan Otomatis')
            ->assertSee('sesuai pengaturan pengawasan ujian')
            ->assertDontSee('Pelanggaran:')
            ->assertDontSee('dengan mandiri dan jujur');
    }

    public function test_answer_options_can_be_shuffled_per_attempt(): void
    {
        $naturalQuiz = $this->createQuiz([
            'title' => 'Kuis Tanpa Acak Pilihan',
            'shuffle_options' => false,
        ]);
        $shuffledQuiz = $this->createQuiz([
            'title' => 'Kuis Dengan Acak Pilihan',
            'shuffle_options' => true,
        ]);

        $naturalOptionIds = $this->createMcQuestion($naturalQuiz, ['Satu', 'Dua', 'Tiga', 'Empat']);
        $shuffledOptionIds = $this->createMcQuestion($shuffledQuiz, ['Alpha', 'Beta', 'Gamma', 'Delta']);

        $this->actingAs($this->siswa)
            ->post(route('siswa.quizzes.start', $naturalQuiz))
            ->assertRedirect();
        $this->actingAs($this->siswa)
            ->post(route('siswa.quizzes.start', $shuffledQuiz))
            ->assertRedirect();

        $naturalAttempt = QuizAttempt::where('quiz_id', $naturalQuiz->id)
            ->where('student_id', $this->siswa->id)
            ->firstOrFail();
        $naturalOrder = $naturalAttempt->attemptQuestions()->firstOrFail()->option_order;

        $this->assertSame($naturalOptionIds, $naturalOrder);

        $shuffledAttempt = QuizAttempt::where('quiz_id', $shuffledQuiz->id)
            ->where('student_id', $this->siswa->id)
            ->firstOrFail();
        $shuffledOrder = $shuffledAttempt->attemptQuestions()->firstOrFail()->option_order;

        $this->assertCount(4, $shuffledOrder);
        $this->assertEqualsCanonicalizing($shuffledOptionIds, $shuffledOrder);

        $response = $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.take', $shuffledAttempt))
            ->assertOk();

        $html = $response->getContent();
        $positions = [];

        foreach ($shuffledOrder as $optionId) {
            $optionText = QuestionOption::findOrFail($optionId)->option_text;
            $positions[] = strpos($html, json_encode($optionText));
        }

        $this->assertNotContains(false, $positions);
        $sortedPositions = $positions;
        sort($sortedPositions);
        $this->assertSame($sortedPositions, $positions);
    }

    public function test_guru_can_reset_student_attempt_so_student_can_retake(): void
    {
        $quiz = $this->createQuiz([], true);

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 80,
            'essay_score' => 0,
            'final_score' => 80,
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.attempts.index', $quiz))
            ->assertOk()
            ->assertSee('Status Pengawasan')
            ->assertSee('Ulangi');

        $this->actingAs($this->guru)
            ->post(route('guru.attempts.reset', $attempt))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('quiz_attempts', ['id' => $attempt->id]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee($quiz->title);

        $this->actingAs($this->siswa)
            ->post(route('siswa.quizzes.start', $quiz))
            ->assertRedirect();

        $this->assertDatabaseCount('quiz_attempts', 1);
        $this->assertNotSame(
            $attempt->id,
            QuizAttempt::where('quiz_id', $quiz->id)->firstOrFail()->id
        );
    }

    public function test_reset_action_is_not_offered_for_in_progress_attempt(): void
    {
        $quiz = $this->createQuiz();

        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(10),
            'submitted_at' => null,
            'status' => 'in_progress',
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now(),
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.attempts.index', $quiz))
            ->assertOk()
            ->assertSee($this->siswa->name)
            ->assertDontSee('Ulangi');
    }

    public function test_guru_can_view_quiz_score_statistics_and_distribution(): void
    {
        $quiz = $this->createQuiz([
            'class_subject_id' => $this->classSubject->id,
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);

        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 50,
            'essay_score' => 20,
            'final_score' => 70,
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $quiz))
            ->assertOk()
            ->assertViewHas('periodOptions', fn ($options) => $options->contains(fn ($option) => $option['label'] === '2026/2027 • Ganjil'))
            ->assertViewHas('defaultPeriodKey', 'semester-'.$this->classSubject->semester_id)
            ->assertSee('Statistik nilai')
            ->assertSee('Pilih ujian')
            ->assertSee('Filter tahun ajaran & semester')
            ->assertSee('Semua periode')
            ->assertSee('Filter kelas')
            ->assertSee('Semua kelas')
            ->assertSee('Filter mata pelajaran')
            ->assertSee('Semua mata pelajaran')
            ->assertSee('Urutkan waktu ujian')
            ->assertSee('Waktu ujian terbaru')
            ->assertSee('Waktu ujian terlama')
            ->assertSee(route('guru.quizzes.recap.print', $quiz), false)
            ->assertSee('Ekspor laporan PDF')
            ->assertDontSee('<select name="quiz_id"', false)
            ->assertSee('Sebaran nilai')
            ->assertSee('60–74')
            ->assertSee('viewBox="0 0 660 205"', false)
            ->assertSee('stroke-width="3"', false)
            ->assertSee('dominant-baseline="central"', false)
            ->assertSee('>100</text>', false)
            ->assertSee('>75</text>', false)
            ->assertSeeText('0 dari 1 siswa')
            ->assertSeeText('50,0')
            ->assertSeeText('/ 70')
            ->assertSeeText('20,0')
            ->assertSeeText('/ 30');
    }

    public function test_teacher_score_picker_combines_academic_year_and_semester(): void
    {
        $ganjil = $this->classSubject->semester;
        $genap = Semester::where('academic_year_id', $ganjil->academic_year_id)
            ->where('id', '!=', $ganjil->id)
            ->firstOrFail();
        $genapClassSubject = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $genap->id,
        ]);
        $ganjilQuiz = $this->createQuiz([
            'class_subject_id' => $this->classSubject->id,
            'title' => 'Kuis Semester Ganjil',
        ]);
        $this->createQuiz([
            'class_subject_id' => $genapClassSubject->id,
            'title' => 'Kuis Semester Genap',
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $ganjilQuiz))
            ->assertOk()
            ->assertViewHas('periodOptions', fn ($options) => $options->contains(fn ($option) => $option['label'] === '2026/2027 • Ganjil')
                && $options->contains(fn ($option) => $option['label'] === '2026/2027 • Genap'))
            ->assertViewHas('quizOptions', fn ($options) => $options->contains(fn ($option) => $option['period_key'] === 'semester-'.$ganjil->id)
                && $options->contains(fn ($option) => $option['period_key'] === 'semester-'.$genap->id))
            ->assertSee('2026/2027 • Ganjil')
            ->assertSee('2026/2027 • Genap');

        $this->actingAs($this->guru)
            ->get(route('guru.statistics.index'))
            ->assertOk()
            ->assertViewHas('quiz', fn ($selected) => (int) $selected->id === $ganjilQuiz->id)
            ->assertViewHas('defaultPeriodKey', 'semester-'.$ganjil->id);
    }

    public function test_teacher_score_picker_lists_all_assigned_subjects(): void
    {
        $additionalSubject = Subject::create(['code' => 'BASDAT', 'name' => 'Basis Data']);
        ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $additionalSubject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $this->classSubject->semester_id,
        ]);
        $quiz = $this->createQuiz(['class_subject_id' => $this->classSubject->id]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $quiz))
            ->assertOk()
            ->assertViewHas('subjectOptions', fn ($options) => $options->contains(fn ($option) => $option['id'] === $this->subject->id)
                && $options->contains(fn ($option) => $option['id'] === $additionalSubject->id))
            ->assertSee('Filter mata pelajaran')
            ->assertSee('Pemrograman Web')
            ->assertSee('Basis Data');
    }

    public function test_score_report_has_a_standalone_print_layout(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap.print', $quiz))
            ->assertOk()
            ->assertSee('Laporan akademik')
            ->assertSee('Statistik Hasil Penilaian')
            ->assertSee($quiz->title)
            ->assertSee('Rincian nilai peserta')
            ->assertSee('@page', false)
            ->assertSee('window.print()', false)
            ->assertDontSee('sidebar-link', false);
    }

    public function test_printed_score_report_uses_only_the_latest_remedial_attempt(): void
    {
        $quiz = $this->createQuiz();
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subDays(2),
            'submitted_at' => now()->subDays(2)->addMinutes(30),
            'status' => 'completed',
            'mc_score' => 7.5,
            'essay_score' => 7.5,
            'final_score' => 15,
        ]);
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 2,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 40,
            'essay_score' => 40,
            'final_score' => 80,
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap.print', $quiz))
            ->assertOk()
            ->assertSeeText('80,0')
            ->assertDontSeeText('15,0')
            ->assertViewHas('averageFinal', 80.0)
            ->assertViewHas('maxFinal', 80.0)
            ->assertViewHas('scoreDistribution', fn (array $distribution) => $distribution['0–59'] === 0 && $distribution['75–84'] === 1)
            ->assertViewHas('attempts', fn ($attempts) => (float) $attempts->get($this->siswa->id)->final_score === 80.0);
    }

    public function test_score_recap_uses_the_teacher_own_kkm(): void
    {
        $this->guru->update(['kkm' => 85]);
        $quiz = $this->createQuiz();
        $this->createCompletedAttempt($quiz, $this->siswa, 80);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $quiz))
            ->assertOk()
            ->assertViewHas('kkm', 85)
            ->assertViewHas('passedCount', 0)
            ->assertViewHas('needsFollowUpCount', 1)
            ->assertSeeText('KKM 85')
            ->assertSeeText('Di bawah KKM (< 85)');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap.print', $quiz))
            ->assertOk()
            ->assertViewHas('kkm', 85)
            ->assertViewHas('passedCount', 0)
            ->assertSeeText('PG 100% • Esai 0% • 85');

        $this->guru->update(['kkm' => 80]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $quiz))
            ->assertOk()
            ->assertViewHas('kkm', 80)
            ->assertViewHas('passedCount', 1)
            ->assertSeeText('Tuntas (≥ 80)');
    }

    public function test_score_statistics_include_all_class_students_and_zero_scores_in_trend(): void
    {
        $previousQuiz = $this->createQuiz(['title' => 'Kuis Sebelumnya']);
        $emptyQuiz = $this->createQuiz(['title' => 'Kuis Belum Dikerjakan']);
        $selectedQuiz = $this->createQuiz(['title' => 'Kuis Terpilih']);

        DB::table('quizzes')->where('id', $previousQuiz->id)->update(['created_at' => now()->subDays(2)]);
        DB::table('quizzes')->where('id', $emptyQuiz->id)->update(['created_at' => now()->subDay()]);

        $passingStudent = User::create([
            'name' => 'Siswa Tuntas',
            'username' => 'siswa-tuntas',
            'email' => null,
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $notStartedStudent = User::create([
            'name' => 'Siswa Belum Mulai',
            'username' => 'siswa-belum-mulai',
            'email' => null,
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $missingScoreStudent = User::create([
            'name' => 'Nilai Belum Tersedia',
            'username' => 'nilai-belum-tersedia',
            'email' => null,
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        StudentClass::create(['student_id' => $passingStudent->id, 'class_id' => $this->class->id]);
        StudentClass::create(['student_id' => $notStartedStudent->id, 'class_id' => $this->class->id]);
        StudentClass::create(['student_id' => $missingScoreStudent->id, 'class_id' => $this->class->id]);

        $this->createCompletedAttempt($previousQuiz, $this->siswa, 50);
        $this->createCompletedAttempt($selectedQuiz, $this->siswa, 50);
        $this->createCompletedAttempt($selectedQuiz, $passingStudent, 100);
        QuizAttempt::create([
            'quiz_id' => $selectedQuiz->id,
            'student_id' => $missingScoreStudent->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $selectedQuiz))
            ->assertOk()
            ->assertSeeText('1 dari 4 siswa kelas')
            ->assertViewHas('passRate', 25.0)
            ->assertViewHas('averageFinal', 37.5)
            ->assertViewHas('minFinal', 0.0)
            ->assertViewHas('needsFollowUpCount', 1)
            ->assertViewHas('scoreDistribution', fn (array $distribution) => $distribution['0–59'] === 3 && $distribution['85–100'] === 1)
            ->assertViewHas('trendData', fn (array $trendData) => array_column($trendData, 'avg') === [12.5, 0.0, 37.5]);
    }

    public function test_score_statistics_can_exclude_students_without_completed_scores(): void
    {
        $quiz = $this->createQuiz(['title' => 'Kuis Mode Exclude']);

        $passingStudent = User::create([
            'name' => 'Siswa Tuntas Exclude',
            'username' => 'siswa-tuntas-exclude',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $notStartedStudent = User::create([
            'name' => 'Siswa Belum Ujian Exclude',
            'username' => 'siswa-belum-ujian-exclude',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $missingScoreStudent = User::create([
            'name' => 'Siswa Nilai Kosong Exclude',
            'username' => 'siswa-nilai-kosong-exclude',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        foreach ([$passingStudent, $notStartedStudent, $missingScoreStudent] as $student) {
            StudentClass::create(['student_id' => $student->id, 'class_id' => $this->class->id]);
        }

        $this->createCompletedAttempt($quiz, $this->siswa, 50);
        $this->createCompletedAttempt($quiz, $passingStudent, 100);
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $missingScoreStudent->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(30),
        ]);

        $excludeUrl = route('guru.quizzes.recap', ['quiz' => $quiz, 'unattempted' => 'exclude']);

        $this->actingAs($this->guru)
            ->get($excludeUrl)
            ->assertOk()
            ->assertSee('role="switch"', false)
            ->assertSee('aria-checked="true"', false)
            ->assertSeeText('1 dari 2 siswa yang sudah ujian • KKM 75')
            ->assertSeeText('2 siswa sudah ujian')
            ->assertSeeText('Siswa Tuntas Exclude')
            ->assertDontSeeText('Siswa Belum Ujian Exclude')
            ->assertDontSeeText('Siswa Nilai Kosong Exclude')
            ->assertSee(route('guru.quizzes.recap.print', ['quiz' => $quiz, 'unattempted' => 'exclude']), false)
            ->assertViewHas('includeUnattempted', false)
            ->assertViewHas('classStudentCount', 4)
            ->assertViewHas('statStudentCount', 2)
            ->assertViewHas('unscoredCount', 2)
            ->assertViewHas('passRate', 50.0)
            ->assertViewHas('averageFinal', 75.0)
            ->assertViewHas('minFinal', 50.0)
            ->assertViewHas('scoreDistribution', fn (array $distribution) => $distribution['0–59'] === 1 && $distribution['85–100'] === 1);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap.print', ['quiz' => $quiz, 'unattempted' => 'exclude']))
            ->assertOk()
            ->assertSeeText('Hanya siswa yang sudah ujian')
            ->assertSeeText('2 peserta sudah ujian')
            ->assertDontSeeText('Siswa Belum Ujian Exclude')
            ->assertDontSeeText('Siswa Nilai Kosong Exclude')
            ->assertViewHas('includeUnattempted', false)
            ->assertViewHas('averageFinal', 75.0);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', ['quiz' => $quiz, 'unattempted' => 'tidak-valid']))
            ->assertOk()
            ->assertSeeText('Siswa Belum Ujian Exclude')
            ->assertSeeText('Siswa Nilai Kosong Exclude')
            ->assertViewHas('includeUnattempted', true)
            ->assertViewHas('statStudentCount', 4);
    }

    public function test_class_progress_score_nodes_have_uniform_size(): void
    {
        $previousQuiz = $this->createQuiz(['title' => 'Kuis Sebelumnya']);
        $selectedQuiz = $this->createQuiz(['title' => 'Kuis Terpilih']);

        DB::table('quizzes')->where('id', $previousQuiz->id)->update(['created_at' => now()->subDay()]);

        // Nilai dengan panjang berbeda (87,5 vs 100) tetap memakai ukuran node yang sama.
        $this->createCompletedAttempt($previousQuiz, $this->siswa, 87.5);
        $this->createCompletedAttempt($selectedQuiz, $this->siswa, 100);

        $response = $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $selectedQuiz))
            ->assertOk()
            ->assertSeeText('Kemajuan kelas');

        preg_match('/<svg[^>]*aria-label="Grafik rata-rata nilai per kuis".*?<\/svg>/s', $response->getContent(), $chart);
        $this->assertNotEmpty($chart);

        preg_match_all('/<circle[^>]*\sr="([^"]+)"/', $chart[0], $nodes);
        $this->assertSame(['16', '16'], $nodes[1]);
    }

    public function test_score_statistics_show_no_pass_rate_before_any_attempt_is_completed(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $quiz))
            ->assertOk()
            ->assertSeeText('0 dari 1 siswa kelas • KKM 75')
            ->assertViewHas('passRate', 0.0)
            ->assertViewHas('averageFinal', 0.0)
            ->assertViewHas('minFinal', 0.0)
            ->assertViewHas('needsFollowUpCount', 0)
            ->assertDontSeeText('siswa memerlukan penguatan materi');
    }

    public function test_teacher_dashboard_average_includes_students_without_scores(): void
    {
        $quiz = $this->createQuiz();
        $this->createCompletedAttempt($quiz, $this->siswa, 100);

        $studentWithoutScore = User::create([
            'name' => 'Siswa Belum Mengerjakan',
            'username' => 'siswa-tanpa-nilai',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        StudentClass::create([
            'student_id' => $studentWithoutScore->id,
            'class_id' => $this->class->id,
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSeeText('50,0')
            ->assertSeeText('Rata-rata seluruh kelas yang Anda ajar')
            ->assertSeeText('Siswa tanpa nilai dihitung 0')
            ->assertViewHas('stats', fn (array $stats) => $stats['average_score'] === 50.0);
    }

    public function test_teacher_dashboard_average_popup_shows_interactive_pie_chart(): void
    {
        $firstQuiz = $this->createQuiz(['title' => 'Kuis Kelas Pertama']);
        $this->createCompletedAttempt($firstQuiz, $this->siswa, 100);

        $firstClassWithoutScore = User::create([
            'name' => 'Siswa Pertama Tanpa Nilai',
            'username' => 'siswa-pertama-tanpa-nilai',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        StudentClass::create([
            'student_id' => $firstClassWithoutScore->id,
            'class_id' => $this->class->id,
        ]);

        $secondClass = SchoolClass::create(['name' => 'X RPL 2', 'academic_year' => '2026/2027']);
        ClassSubject::create([
            'class_id' => $secondClass->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => Semester::current()->id,
        ]);
        $secondClassStudent = User::create([
            'name' => 'Siswa Kelas Kedua',
            'username' => 'siswa-kelas-kedua',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $secondClassWithoutScore = User::create([
            'name' => 'Siswa Kedua Tanpa Nilai',
            'username' => 'siswa-kedua-tanpa-nilai',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        StudentClass::create(['student_id' => $secondClassStudent->id, 'class_id' => $secondClass->id]);
        StudentClass::create(['student_id' => $secondClassWithoutScore->id, 'class_id' => $secondClass->id]);

        $secondQuiz = $this->createQuiz([
            'title' => 'Kuis Kelas Kedua',
            'class_id' => $secondClass->id,
        ]);
        $this->createCompletedAttempt($secondQuiz, $secondClassStudent, 80);

        $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Rata-rata nilai per kelas')
            ->assertSee('Grafik distribusi rata-rata nilai per kelas')
            ->assertDontSee('Kelas terpilih')
            ->assertSee('role="radiogroup"', false)
            ->assertDontSee('dashboard-class-average', false)
            ->assertSeeText('45,0')
            ->assertSeeText('50,0')
            ->assertSeeText('40,0')
            ->assertSee('X RPL 1')
            ->assertSee('X RPL 2')
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('stroke-dasharray=', false)
            ->assertSee('selectClass(', false)
            ->assertViewHas('stats', fn (array $stats) => $stats['average_score'] === 45.0)
            ->assertViewHas('classAverageOptions', fn ($options) => $options->pluck('average_score')->all() === [50.0, 40.0]
                && $options->pluck('share_label')->all() === ['55,6', '44,4']);
    }

    public function test_teacher_dashboard_average_includes_taught_class_without_quiz(): void
    {
        $this->createCompletedAttempt($this->createQuiz(), $this->siswa, 100);

        $classWithoutQuiz = SchoolClass::create(['name' => 'X RPL 3', 'academic_year' => '2026/2027']);
        ClassSubject::create([
            'class_id' => $classWithoutQuiz->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => Semester::current()->id,
        ]);

        foreach (range(1, 2) as $index) {
            $student = User::create([
                'name' => 'Siswa Tanpa Kuis '.$index,
                'username' => 'siswa-tanpa-kuis-'.$index,
                'password' => Hash::make('password'),
                'role' => 'siswa',
                'is_active' => true,
            ]);
            StudentClass::create(['student_id' => $student->id, 'class_id' => $classWithoutQuiz->id]);
        }

        $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['average_score'] === 50.0
                && $stats['taught_classes'] === 2)
            ->assertViewHas('classAverageOptions', fn ($options) => $options->pluck('average_score')->all() === [100.0, 0.0]);
    }

    public function test_completed_participant_can_manually_adjust_both_score_components(): void
    {
        $quiz = $this->createQuiz([
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);
        $this->createMcQuestion($quiz, ['Benar', 'Salah']);
        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'question_text' => 'Jelaskan konsepnya.',
            'score_weight' => 100,
        ]);
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 55,
            'essay_score' => 20,
            'final_score' => 75,
            'is_in_fullscreen' => true,
            'violation_count' => 0,
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.attempts.index', $quiz))
            ->assertOk()
            ->assertSee(route('guru.attempts.scores.edit', $attempt), false)
            ->assertSee('Ubah Nilai PG &amp; Esai', false);

        $this->actingAs($this->guru)
            ->get(route('guru.attempts.scores.edit', $attempt))
            ->assertOk()
            ->assertSee('Pilihan ganda')
            ->assertSee('Esai')
            ->assertSee('Gunakan Nilai Otomatis');

        $this->actingAs($this->guru)
            ->put(route('guru.attempts.scores.update', $attempt), [
                'action' => 'manual',
                'mc_score' => 62,
                'essay_score' => 18,
            ])
            ->assertRedirect(route('guru.quizzes.attempts.index', $quiz))
            ->assertSessionHas('success');

        $attempt->refresh();
        $this->assertSame(62.0, (float) $attempt->mc_score);
        $this->assertSame(18.0, (float) $attempt->essay_score);
        $this->assertSame(80.0, (float) $attempt->final_score);
        $this->assertSame(62.0, (float) $attempt->mc_score_override);
        $this->assertSame(18.0, (float) $attempt->essay_score_override);

        app(QuizGradingService::class)->calculateFinalScore($attempt->fresh());
        $attempt->refresh();
        $this->assertSame(80.0, (float) $attempt->final_score);

        $this->actingAs($this->guru)
            ->put(route('guru.attempts.scores.update', $attempt), [
                'action' => 'manual',
                'mc_score' => 70.01,
                'essay_score' => 18,
            ])
            ->assertSessionHasErrors('mc_score');

        $this->actingAs($this->guru)
            ->put(route('guru.attempts.scores.update', $attempt), ['action' => 'automatic'])
            ->assertRedirect(route('guru.quizzes.attempts.index', $quiz))
            ->assertSessionHas('success');

        $attempt->refresh();
        $this->assertNull($attempt->mc_score_override);
        $this->assertNull($attempt->essay_score_override);
        $this->assertSame(0.0, (float) $attempt->final_score);
    }

    public function test_weight_distribution_is_only_shown_when_quiz_has_both_question_types(): void
    {
        $quiz = $this->createQuiz([
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);
        $this->createMcQuestion($quiz, ['Benar', 'Salah']);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertDontSee('Pembagian Bobot Nilai');

        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'question_text' => 'Jelaskan konsepnya.',
            'score_weight' => 100,
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Pembagian Bobot Nilai');
    }

    public function test_quiz_with_only_multiple_choice_questions_uses_full_mc_weight(): void
    {
        $quiz = $this->createQuiz([
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'multiple_choice',
                'question_text' => 'Pilih jawaban yang benar.',
                'options' => ['Benar', 'Salah'],
                'correct_option_index' => 0,
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz));

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'weight_mc' => 100,
            'weight_essay' => 0,
        ]);
        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'score_weight' => 100,
        ]);
    }

    public function test_quiz_with_only_essay_questions_uses_full_essay_weight(): void
    {
        $quiz = $this->createQuiz([
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'essay',
                'question_text' => 'Jelaskan konsepnya.',
                'grading_guidelines' => 'Jawaban lengkap dan benar.',
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz));

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'weight_mc' => 0,
            'weight_essay' => 100,
        ]);
        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'score_weight' => 100,
        ]);
    }

    public function test_adding_essay_question_resets_weights_to_fifty_fifty(): void
    {
        $quiz = $this->createQuiz([
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'multiple_choice',
                'question_text' => 'Pilih jawaban yang benar.',
                'options' => ['Benar', 'Salah'],
                'correct_option_index' => 0,
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz));

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'weight_mc' => 100,
            'weight_essay' => 0,
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'essay',
                'question_text' => 'Jelaskan konsepnya.',
                'grading_guidelines' => 'Jawaban lengkap dan benar.',
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz));

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'weight_mc' => 50,
            'weight_essay' => 50,
        ]);

        foreach (Question::where('quiz_id', $quiz->id)->get() as $question) {
            $this->assertEquals(50, $question->score_weight);
        }
    }

    public function test_adding_mc_question_to_essay_only_quiz_also_resets_weights_to_fifty_fifty(): void
    {
        $quiz = $this->createQuiz([
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'essay',
                'question_text' => 'Jelaskan konsepnya.',
                'grading_guidelines' => 'Jawaban lengkap dan benar.',
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz));

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'multiple_choice',
                'question_text' => 'Pilih jawaban yang benar.',
                'options' => ['Benar', 'Salah'],
                'correct_option_index' => 0,
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz));

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'weight_mc' => 50,
            'weight_essay' => 50,
        ]);
    }

    public function test_deleting_last_essay_question_restores_full_mc_weight(): void
    {
        $quiz = $this->createQuiz([
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);

        $mcQuestion = Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Pilih jawaban yang benar.',
            'score_weight' => 35,
        ]);
        $essayQuestion = Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'question_text' => 'Jelaskan konsepnya.',
            'score_weight' => 30,
        ]);

        $this->actingAs($this->guru)
            ->delete(route('guru.questions.destroy', $essayQuestion))
            ->assertRedirect(route('guru.quizzes.show', $quiz));

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'weight_mc' => 100,
            'weight_essay' => 0,
        ]);
        $this->assertDatabaseHas('questions', [
            'id' => $mcQuestion->id,
            'score_weight' => 100,
        ]);
    }

    public function test_guru_can_save_essay_question_without_hidden_choice_fields_blocking_form(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.create', $quiz))
            ->assertOk()
            ->assertSee(':disabled="type !== \'multiple_choice\'"', false);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'essay',
                'question_text' => 'Jelaskan perbedaan frontend dan backend.',
                'grading_guidelines' => 'Jelaskan fungsi keduanya.',
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'question_text' => 'Jelaskan perbedaan frontend dan backend.',
        ]);
    }

    public function test_question_creation_rejects_correct_option_index_outside_available_options(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->guru)
            ->from(route('guru.quizzes.questions.create', $quiz))
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'multiple_choice',
                'question_text' => 'Pilih jawaban yang benar.',
                'options' => ['Pilihan A', 'Pilihan B'],
                'correct_option_index' => 2,
            ])
            ->assertRedirect(route('guru.quizzes.questions.create', $quiz))
            ->assertSessionHasErrors('correct_option_index');

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_guru_can_create_multiple_choice_question_up_to_option_e(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.create', $quiz))
            ->assertOk()
            ->assertSee('Isi teks pilihan E');

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'multiple_choice',
                'question_text' => 'Pilih jawaban yang paling tepat.',
                'options' => ['Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'Pilihan E'],
                'correct_option_index' => 4,
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz))
            ->assertSessionHas('success');

        $question = Question::where('quiz_id', $quiz->id)->firstOrFail();

        $this->assertSame(
            ['A', 'B', 'C', 'D', 'E'],
            $question->options()->orderBy('id')->pluck('option_label')->all()
        );
        $this->assertTrue((bool) $question->options()->orderBy('id')->skip(4)->first()->is_correct);
    }

    public function test_blank_option_e_is_ignored_and_correct_index_is_kept(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'multiple_choice',
                'question_text' => 'Soal dengan opsi E kosong.',
                'options' => ['Pilihan A', 'Jawaban benar', 'Pilihan C', 'Pilihan D', ''],
                'correct_option_index' => 1,
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz))
            ->assertSessionHas('success');

        $question = Question::where('quiz_id', $quiz->id)->firstOrFail();

        $this->assertSame(
            ['A', 'B', 'C', 'D'],
            $question->options()->orderBy('id')->pluck('option_label')->all()
        );
        $this->assertSame('Jawaban benar', $question->options()->orderBy('id')->skip(1)->first()->option_text);
        $this->assertTrue((bool) $question->options()->orderBy('id')->skip(1)->first()->is_correct);
    }

    public function test_guru_can_add_option_e_when_editing_existing_question(): void
    {
        $quiz = $this->createQuiz();
        $question = Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal lama dengan empat pilihan.',
            'score_weight' => 100,
        ]);

        foreach (['A', 'B', 'C', 'D'] as $label) {
            QuestionOption::create([
                'question_id' => $question->id,
                'option_label' => $label,
                'option_text' => "Pilihan {$label}",
                'is_correct' => $label === 'A',
            ]);
        }

        $this->actingAs($this->guru)
            ->get(route('guru.questions.edit', $question))
            ->assertOk()
            ->assertSee('Isi minimal 2 pilihan');

        $this->actingAs($this->guru)
            ->put(route('guru.questions.update', $question), [
                'question_text' => 'Soal yang sudah memiliki lima pilihan.',
                'options' => ['Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'Pilihan E'],
                'correct_option_index' => 4,
            ])
            ->assertRedirect(route('guru.quizzes.show', $quiz))
            ->assertSessionHas('success');

        $this->assertSame(
            ['A', 'B', 'C', 'D', 'E'],
            $question->options()->orderBy('id')->pluck('option_label')->all()
        );
        $this->assertTrue((bool) $question->options()->orderBy('id')->skip(4)->first()->is_correct);
    }

    public function test_weight_update_rejects_zero_weight_for_question_type_that_exists(): void
    {
        $quiz = $this->createQuiz([
            'weight_mc' => 50,
            'weight_essay' => 50,
        ]);

        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal PG.',
            'score_weight' => 50,
        ]);

        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.weights', $quiz), [
                'weight_mc' => 0,
                'weight_essay' => 100,
            ])
            ->assertSessionHasErrors('weight_mc');

        $this->assertSame(50, $quiz->fresh()->weight_mc);
        $this->assertSame(50, $quiz->fresh()->weight_essay);
    }

    public function test_quiz_with_student_attempts_cannot_be_deleted(): void
    {
        $quiz = $this->createQuiz();
        $this->createCompletedAttempt($quiz, $this->siswa, 80);

        $this->actingAs($this->guru)
            ->delete(route('guru.quizzes.destroy', $quiz))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('quizzes', ['id' => $quiz->id]);
    }

    private function createCompletedAttempt(Quiz $quiz, User $student, float $score): QuizAttempt
    {
        return QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => $score,
            'essay_score' => 0,
            'final_score' => $score,
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(30),
        ]);
    }

    private function createMcQuestion(Quiz $quiz, array $optionTexts): array
    {
        $question = Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Pilih jawaban yang benar.',
            'score_weight' => 100,
        ]);

        $optionIds = [];

        foreach ($optionTexts as $index => $text) {
            $optionIds[] = QuestionOption::create([
                'question_id' => $question->id,
                'option_label' => chr(65 + $index),
                'option_text' => $text,
                'is_correct' => $index === 0,
            ])->id;
        }

        return $optionIds;
    }

    private function createQuiz(array $overrides = [], bool $withQuestion = false): Quiz
    {
        $quiz = Quiz::create(array_merge([
            'teacher_id' => $this->guru->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'title' => 'Kuis Pengaturan Ujian',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc' => 100,
            'weight_essay' => 0,
            'status' => 'published',
        ], $overrides));

        if ($withQuestion) {
            Question::create([
                'quiz_id' => $quiz->id,
                'type' => 'multiple_choice',
                'question_text' => 'Soal contoh untuk pengaturan ujian.',
                'score_weight' => 100,
            ]);
        }

        return $quiz;
    }
}
