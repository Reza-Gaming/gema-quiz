<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\StudentAnswer;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NewFeaturesTest extends TestCase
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
            'username' => 'guru-baru',
            'email' => 'guru-baru@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->siswa = User::create([
            'name' => 'Ahmad Siswa',
            'username' => 'siswa-baru',
            'nis' => '12345',
            'email' => 'siswa-baru@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $semester = Semester::current();

        StudentClass::create(['student_id' => $this->siswa->id, 'class_id' => $this->class->id]);

        $this->classSubject = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $semester->id,
        ]);
    }

    public function test_essay_rubric_is_saved_and_used_to_compute_score(): void
    {
        $quiz = $this->createQuiz(['weight_mc' => 0, 'weight_essay' => 100, 'status' => 'published']);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $quiz), [
                'type' => 'essay',
                'question_text' => 'Jelaskan konsep normalisasi basis data.',
                'rubric' => [
                    ['criterion' => 'Menjelaskan definisi', 'points' => 2],
                    ['criterion' => 'Menyebutkan contoh', 'points' => 2],
                ],
            ])
            ->assertRedirect();

        $question = $quiz->questions()->firstOrFail();
        $this->assertCount(2, $question->rubric);
        $this->assertSame(4.0, $question->rubricMaxPoints());

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(10),
            'submitted_at' => now()->subMinute(),
            'status' => 'grading_pending',
        ]);

        $answer = StudentAnswer::create([
            'quiz_attempt_id' => $attempt->id,
            'question_id' => $question->id,
            'essay_answer' => 'Normalisasi adalah proses mengorganisasi data.',
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.attempts.grade', $attempt))
            ->assertOk()
            ->assertSee('Rubrik penilaian terstruktur')
            ->assertSee('Menjelaskan definisi');

        $this->actingAs($this->guru)
            ->post(route('guru.attempts.grade.save', $attempt), [
                'grades' => [
                    [
                        'answer_id' => $answer->id,
                        'score' => 0,
                        'feedback' => 'Cukup.',
                        'rubric' => [2, 1],
                    ],
                ],
            ])
            ->assertRedirect();

        $grade = $answer->fresh()->essayGrade;
        $this->assertNotNull($grade);
        $this->assertSame('3.00', $grade->score);
        $this->assertCount(2, $grade->rubric_scores);
        $this->assertSame(1.0, (float) $grade->rubric_scores[1]['earned']);
    }

    public function test_publishing_quiz_notifies_students(): void
    {
        $quiz = $this->createQuiz(['status' => 'draft']);
        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal contoh.',
            'score_weight' => 100,
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.publish', $quiz))
            ->assertRedirect();

        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->siswa->id,
            'type' => 'quiz',
        ]);

        $this->actingAs($this->siswa)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Kuis baru tersedia');

        $this->actingAs($this->siswa)
            ->patch(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, SystemNotification::where('user_id', $this->siswa->id)->whereNull('read_at')->count());
    }

    public function test_question_can_be_copied_to_another_quiz(): void
    {
        $source = $this->createQuiz(['title' => 'Kuis Sumber']);
        $target = $this->createQuiz(['title' => 'Kuis Tujuan', 'status' => 'draft']);

        $question = Question::create([
            'quiz_id' => $source->id,
            'type' => 'multiple_choice',
            'question_text' => 'Ibu kota Indonesia?',
            'topic' => 'Geografi',
            'difficulty' => 'easy',
            'score_weight' => 50,
        ]);
        $question->options()->create(['option_label' => 'A', 'option_text' => 'Jakarta', 'is_correct' => true]);
        $question->options()->create(['option_label' => 'B', 'option_text' => 'Bandung', 'is_correct' => false]);

        $this->actingAs($this->guru)
            ->post(route('guru.bank.questions.copy', $question), ['target_quiz_id' => $target->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $copy = Question::where('quiz_id', $target->id)->firstOrFail();
        $this->assertSame('Geografi', $copy->topic);
        $this->assertSame('easy', $copy->difficulty);
        $this->assertCount(2, $copy->options);
        $this->assertTrue($copy->options->firstWhere('option_text', 'Jakarta')->is_correct);
    }

    public function test_quiz_can_be_duplicated_to_another_class_assignment(): void
    {
        $otherClass = SchoolClass::create(['name' => 'XI RPL 1', 'academic_year' => '2026/2027']);
        $target = ClassSubject::create([
            'class_id' => $otherClass->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => Semester::current()->id,
        ]);

        $quiz = $this->createQuiz(['title' => 'Kuis Asli']);
        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'question_text' => 'Soal esai asli.',
            'score_weight' => 100,
            'rubric' => [['criterion' => 'Isi', 'points' => 100]],
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.duplicate', $quiz), ['class_subject_id' => $target->id])
            ->assertRedirect();

        $copy = Quiz::where('class_subject_id', $target->id)->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $this->assertSame($otherClass->id, $copy->class_id);
        $this->assertCount(1, $copy->questions);
        $this->assertSame('Isi', $copy->questions->first()->rubric[0]['criterion']);
    }

    public function test_grade_recap_can_be_exported_as_csv_and_analysis_rendered(): void
    {
        $quiz = $this->createQuiz();
        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal analisis.',
            'score_weight' => 100,
        ]);
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now()->subMinutes(10),
            'status' => 'completed',
            'mc_score' => 100,
            'essay_score' => 0,
            'final_score' => 100,
        ]);

        $response = $this->actingAs($this->guru)->get(route('guru.quizzes.recap.export', $quiz));
        $response->assertOk();
        $this->assertStringContainsString('Nama siswa', $response->getContent());
        $this->assertStringContainsString($this->siswa->name, $response->getContent());

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap.analysis', $quiz))
            ->assertOk()
            ->assertSee('Analisis butir soal')
            ->assertSee('Soal analisis.');
    }

    public function test_admin_can_import_students_from_csv(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-baru',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'siswa.csv',
            "nama,username,nis,nism,email,kelas\nAni Lestari,ani-baru,55555,66666,ani@example.test,X RPL 1\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.users.import'), ['file' => $file])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['username' => 'ani-baru', 'role' => 'siswa', 'nis' => '55555']);
        $ani = User::where('username', 'ani-baru')->firstOrFail();
        $this->assertDatabaseHas('class_enrollments', ['student_id' => $ani->id, 'class_id' => $this->class->id]);
    }

    public function test_teacher_can_force_submit_in_progress_attempt(): void
    {
        $quiz = $this->createQuiz(['status' => 'published']);
        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal paksa kumpul.',
            'score_weight' => 100,
        ]);

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(5),
            'status' => 'in_progress',
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.attempts.force-submit', $attempt))
            ->assertRedirect()
            ->assertSessionHas('success');

        $attempt->refresh();
        $this->assertNotNull($attempt->submitted_at);
        $this->assertContains($attempt->status, ['completed', 'grading_pending']);
    }

    public function test_two_factor_enable_login_challenge_and_disable_flow(): void
    {
        $this->actingAs($this->guru)
            ->post(route('account.two-factor.enable'), ['password' => 'password'])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('two_factor_setup');

        $this->guru->refresh();
        $secret = $this->guru->two_factor_secret;
        $this->assertNotEmpty($secret);
        $this->assertNull($this->guru->two_factor_confirmed_at);

        $this->actingAs($this->guru)
            ->post(route('account.two-factor.confirm'), ['code' => TwoFactorService::codeAt($secret)])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('two_factor_recovery_codes');

        $this->assertNotNull($this->guru->fresh()->two_factor_confirmed_at);

        $this->post(route('logout'));

        $this->post(route('login'), [
            'login' => $this->guru->username,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();

        $this->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertSee('Verifikasi dua faktor');

        $this->post(route('two-factor.verify'), [
            'code' => TwoFactorService::codeAt($secret),
        ])->assertRedirect(route('guru.dashboard'));

        $this->assertAuthenticatedAs($this->guru->fresh());

        $this->actingAs($this->guru->fresh())
            ->post(route('account.two-factor.disable'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');

        $this->actingAs($this->guru->fresh())
            ->post(route('account.two-factor.disable'), ['password' => 'password'])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success');

        $this->assertNull($this->guru->fresh()->two_factor_secret);
        $this->assertNull($this->guru->fresh()->two_factor_confirmed_at);
    }

    public function test_two_factor_setup_shows_copy_button_for_secret(): void
    {
        $this->actingAs($this->guru)
            ->post(route('account.two-factor.enable'), ['password' => 'password'])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('two_factor_setup');

        $this->actingAs($this->guru)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('id="copyTwoFactorSecret"', false)
            ->assertSee('Salin kunci rahasia authenticator')
            ->assertSee('data-two-factor-secret', false);
    }

    public function test_student_cannot_enable_two_factor(): void
    {
        $this->actingAs($this->siswa)
            ->post(route('account.two-factor.enable'), ['password' => 'password'])
            ->assertForbidden();
    }

    public function test_recovery_code_can_be_used_once_for_login(): void
    {
        $secret = TwoFactorService::generateSecret();
        $recoveryCodes = TwoFactorService::generateRecoveryCodes(2);

        $this->guru->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => collect($recoveryCodes)
                ->map(fn (string $code) => TwoFactorService::hashRecoveryCode($code))
                ->all(),
        ])->save();

        $this->post(route('login'), [
            'login' => $this->guru->username,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.verify'), ['code' => $recoveryCodes[0]])
            ->assertRedirect(route('guru.dashboard'));

        $this->assertAuthenticatedAs($this->guru->fresh());
        $this->assertCount(1, $this->guru->fresh()->two_factor_recovery_codes);

        $this->post(route('logout'));

        $this->post(route('login'), [
            'login' => $this->guru->username,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.verify'), ['code' => $recoveryCodes[0]])
            ->assertSessionHasErrors('code');
    }

    private function createQuiz(array $overrides = []): Quiz
    {
        return Quiz::create(array_merge([
            'teacher_id' => $this->guru->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'class_subject_id' => $this->classSubject->id,
            'title' => 'Kuis Baru',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc' => 100,
            'weight_essay' => 0,
            'status' => 'published',
        ], $overrides));
    }
}
