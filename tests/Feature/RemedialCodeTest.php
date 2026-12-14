<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\RemedialCode;
use App\Models\SchoolClass;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RemedialCodeTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private SchoolClass $class;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027']);
        $this->subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);

        $this->guru = User::create([
            'name' => 'Budi Guru',
            'username' => 'guru-remedial',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->siswa = User::create([
            'name' => 'Ahmad Siswa',
            'username' => 'siswa-remedial',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        StudentClass::create(['student_id' => $this->siswa->id, 'class_id' => $this->class->id]);
    }

    public function test_teacher_can_generate_a_six_digit_remedial_code_for_their_quiz(): void
    {
        $quiz = $this->createQuiz();
        $this->createQuestion($quiz);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.remedial-codes.store', $quiz), ['duration_minutes' => 90])
            ->assertRedirect()
            ->assertSessionHas('success');

        $code = RemedialCode::firstOrFail();

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $code->code);
        $this->assertSame($quiz->id, $code->quiz_id);
        $this->assertSame($this->guru->id, $code->teacher_id);
        $this->assertTrue($code->is_active);
        $this->assertTrue(
            $code->expires_at->between(now()->addMinutes(90)->subMinute(), now()->addMinutes(90)->addMinute())
        );

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Kode Ujian Susulan / Remedial')
            ->assertSee($code->code)
            ->assertSee('name="duration_minutes"', false)
            ->assertSee('value="0"', false)
            ->assertSee('Maksimal 4320 menit (72 jam / 3 hari)')
            ->assertDontSee('1 jam = 60 menit');
    }

    public function test_teacher_cannot_generate_a_code_for_another_teachers_quiz(): void
    {
        $otherTeacher = User::create([
            'name' => 'Guru Lain',
            'username' => 'guru-lain',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);
        $quiz = $this->createQuiz();
        $this->createQuestion($quiz);

        $this->actingAs($otherTeacher)
            ->post(route('guru.quizzes.remedial-codes.store', $quiz), ['duration_minutes' => 1440])
            ->assertForbidden();

        $this->assertDatabaseCount('remedial_codes', 0);
    }

    public function test_code_cannot_be_generated_for_draft_or_empty_quiz(): void
    {
        $draftQuiz = $this->createQuiz(['status' => 'draft']);
        $this->createQuestion($draftQuiz);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.remedial-codes.store', $draftQuiz), ['duration_minutes' => 1440])
            ->assertSessionHas('error');

        $emptyQuiz = $this->createQuiz(['title' => 'Kuis Tanpa Soal']);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.remedial-codes.store', $emptyQuiz), ['duration_minutes' => 1440])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('remedial_codes', 0);
    }

    public function test_remedial_card_only_appears_for_closed_quizzes(): void
    {
        $publishedQuiz = $this->createQuiz(['status' => 'published']);
        $this->createQuestion($publishedQuiz);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $publishedQuiz))
            ->assertOk()
            ->assertDontSee('Kode Ujian Susulan / Remedial');

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.remedial-codes.store', $publishedQuiz), ['duration_minutes' => 60])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('remedial_codes', 0);

        $closedQuiz = $this->createQuiz(['title' => 'Kuis Sudah Ditutup']);
        $this->createQuestion($closedQuiz);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $closedQuiz))
            ->assertOk()
            ->assertSee('Kode Ujian Susulan / Remedial')
            ->assertSee('name="duration_minutes"', false)
            ->assertSee('max="4320"', false)
            ->assertSee('Maksimal 4320 menit (72 jam / 3 hari)', false)
            ->assertSee('Remedial')
            ->assertSee('Ujian Susulan')
            ->assertDontSee('Bisa Keduanya')
            ->assertDontSee('Pilihan cepat');
    }

    public function test_remedial_code_stops_working_when_quiz_is_published_again(): void
    {
        $quiz = $this->createQuiz();
        $this->createQuestion($quiz);
        $code = $this->createCode($quiz);

        $quiz->update(['status' => 'published', 'end_time' => now()->addDay()]);

        $this->actingAs($this->siswa)
            ->post(route('siswa.remedial.redeem'), ['code' => $code->code])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    public function test_teacher_can_deactivate_a_code(): void
    {
        $quiz = $this->createQuiz();
        $this->createQuestion($quiz);
        $code = $this->createCode($quiz);

        $this->actingAs($this->guru)
            ->post(route('guru.remedial-codes.deactivate', $code))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($code->fresh()->is_active);

        $this->actingAs($this->siswa)
            ->post(route('siswa.remedial.redeem'), ['code' => $code->code])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    public function test_student_can_use_a_code_to_retake_a_closed_quiz(): void
    {
        $quiz = $this->createQuiz([
            'status' => 'closed',
            'start_time' => now()->subDays(2),
            'end_time' => now()->subDay(),
        ]);
        $this->createQuestion($quiz);
        $code = $this->createCode($quiz);

        $previousAttempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subDays(2),
            'submitted_at' => now()->subDays(2)->addHour(),
            'status' => 'completed',
            'mc_score' => 60,
            'essay_score' => 0,
            'final_score' => 60,
        ]);

        $response = $this->actingAs($this->siswa)
            ->post(route('siswa.remedial.redeem'), ['code' => $code->code])
            ->assertSessionHas('success');

        $attempt = QuizAttempt::where('student_id', $this->siswa->id)
            ->where('remedial_code_id', $code->id)
            ->firstOrFail();

        $response->assertRedirect(route('siswa.attempts.take', $attempt));

        $this->assertSame(2, $attempt->attempt_number);
        $this->assertSame('in_progress', $attempt->status);
        $this->assertSame(2, QuizAttempt::where('quiz_id', $quiz->id)->where('student_id', $this->siswa->id)->count());
        $this->assertDatabaseHas('quiz_attempts', ['id' => $previousAttempt->id]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.take', $attempt))
            ->assertOk()
            ->assertSee('Soal remedial contoh');

        $this->actingAs($this->siswa)
            ->post(route('siswa.remedial.redeem'), ['code' => $code->code])
            ->assertSessionHasErrors('code');

        $this->assertSame(
            1,
            QuizAttempt::where('student_id', $this->siswa->id)->where('remedial_code_id', $code->id)->count()
        );
    }

    public function test_expired_or_inactive_codes_cannot_be_used(): void
    {
        $quiz = $this->createQuiz();
        $this->createQuestion($quiz);

        $expired = $this->createCode($quiz, [
            'code' => '111111',
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($this->siswa)
            ->post(route('siswa.remedial.redeem'), ['code' => $expired->code])
            ->assertSessionHasErrors('code');

        $inactive = $this->createCode($quiz, [
            'code' => '222222',
            'is_active' => false,
        ]);

        $this->actingAs($this->siswa)
            ->post(route('siswa.remedial.redeem'), ['code' => $inactive->code])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    public function test_code_only_works_for_students_enrolled_in_the_quiz_class(): void
    {
        $otherClass = SchoolClass::create(['name' => 'X RPL 2', 'academic_year' => '2026/2027']);
        $otherStudent = User::create([
            'name' => 'Siswa Kelas Lain',
            'username' => 'siswa-kelas-lain',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        StudentClass::create(['student_id' => $otherStudent->id, 'class_id' => $otherClass->id]);

        $quiz = $this->createQuiz();
        $this->createQuestion($quiz);
        $code = $this->createCode($quiz);

        $this->actingAs($otherStudent)
            ->post(route('siswa.remedial.redeem'), ['code' => $code->code])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    public function test_code_must_contain_exactly_six_digits(): void
    {
        $this->actingAs($this->siswa)
            ->post(route('siswa.remedial.redeem'), ['code' => '12345'])
            ->assertSessionHasErrors('code');

        $this->actingAs($this->siswa)
            ->post(route('siswa.remedial.redeem'), ['code' => 'ABCDEF'])
            ->assertSessionHasErrors('code');
    }

    public function test_student_remedial_page_lists_remedial_attempts(): void
    {
        $quiz = $this->createQuiz(['title' => 'Kuis Susulan Pemrograman']);
        $this->createQuestion($quiz);
        $code = $this->createCode($quiz, ['code' => '654321']);

        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'remedial_code_id' => $code->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 2,
            'started_at' => now()->subMinutes(10),
            'status' => 'in_progress',
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.remedial.index'))
            ->assertOk()
            ->assertSee('Ujian susulan')
            ->assertSee('Riwayat Ujian Susulan')
            ->assertSee('Kuis Susulan Pemrograman')
            ->assertSee('654321')
            ->assertSee('Lanjutkan')
            ->assertSee('data-otp-digit', false)
            ->assertSee('maxlength="1"', false)
            ->assertSee('name="code"', false)
            ->assertSee('digits: ["","","","","",""]', false);
    }

    public function test_remedial_and_susulan_attempts_are_labeled_in_tables(): void
    {
        $quiz = $this->createQuiz(['title' => 'Kuis Berlabel Susulan']);
        $this->createQuestion($quiz);

        $remedialCode = $this->createCode($quiz, ['code' => '111111', 'type' => 'remedial']);
        $susulanCode = $this->createCode($quiz, ['code' => '222222', 'type' => 'susulan']);

        foreach ([$remedialCode, $susulanCode] as $index => $code) {
            QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $this->siswa->id,
                'attempt_number' => $index + 1,
                'remedial_code_id' => $code->id,
                'started_at' => now()->subHour(),
                'submitted_at' => now()->subMinutes(30),
                'status' => 'completed',
                'final_score' => 80,
            ]);
        }

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index'))
            ->assertOk()
            ->assertSee('Memiliki ujian susulan / remedial');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.attempts.index', $quiz))
            ->assertOk()
            ->assertSee('Remedial')
            ->assertSee('Ujian Susulan')
            ->assertSee('type-remedial')
            ->assertSee('type-susulan');

        // Rekap menampilkan attempt terbaru per siswa, jadi hanya label susulan yang muncul.
        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $quiz))
            ->assertOk()
            ->assertSee('Ujian Susulan');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap.print', $quiz))
            ->assertOk()
            ->assertSee('Ujian Susulan');

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index'))
            ->assertOk()
            ->assertSee('Remedial')
            ->assertSee('Ujian Susulan');

        $this->actingAs($this->siswa)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Remedial')
            ->assertSee('Ujian Susulan');

        $this->actingAs($this->siswa)
            ->get(route('siswa.remedial.index'))
            ->assertOk()
            ->assertSee('Remedial')
            ->assertSee('Ujian Susulan')
            ->assertSee('80,0');
    }

    public function test_student_portal_requires_authentication(): void
    {
        $this->get(route('siswa.remedial.index'))->assertRedirect(route('login'));
        $this->post(route('siswa.remedial.redeem'), ['code' => '123456'])->assertRedirect(route('login'));
    }

    public function test_teacher_cannot_open_the_student_remedial_portal(): void
    {
        $this->actingAs($this->guru)
            ->get(route('siswa.remedial.index'))
            ->assertForbidden();

        $this->actingAs($this->guru)
            ->post(route('siswa.remedial.redeem'), ['code' => '123456'])
            ->assertForbidden();
    }

    public function test_duration_minutes_must_be_between_one_and_4320(): void
    {
        $quiz = $this->createQuiz();
        $this->createQuestion($quiz);

        foreach ([0, 4321] as $minutes) {
            $this->actingAs($this->guru)
                ->post(route('guru.quizzes.remedial-codes.store', $quiz), ['duration_minutes' => $minutes])
                ->assertSessionHasErrors('duration_minutes');
        }

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.remedial-codes.store', $quiz), [])
            ->assertSessionHasErrors('duration_minutes');

        $this->assertDatabaseCount('remedial_codes', 0);
    }

    public function test_teacher_cannot_deactivate_another_teachers_code(): void
    {
        $otherTeacher = User::create([
            'name' => 'Guru Lain',
            'username' => 'guru-lain-kode',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);
        $quiz = $this->createQuiz();
        $this->createQuestion($quiz);
        $code = $this->createCode($quiz);

        $this->actingAs($otherTeacher)
            ->post(route('guru.remedial-codes.deactivate', $code))
            ->assertForbidden();

        $this->assertTrue($code->fresh()->is_active);
    }

    private function createCode(Quiz $quiz, array $overrides = []): RemedialCode
    {
        return RemedialCode::create(array_merge([
            'quiz_id' => $quiz->id,
            'teacher_id' => $this->guru->id,
            'code' => '123456',
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ], $overrides));
    }

    private function createQuestion(Quiz $quiz): Question
    {
        $question = Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal remedial contoh',
            'score_weight' => 100,
        ]);

        QuestionOption::create([
            'question_id' => $question->id,
            'option_label' => 'A',
            'option_text' => 'Jawaban benar',
            'is_correct' => true,
        ]);

        QuestionOption::create([
            'question_id' => $question->id,
            'option_label' => 'B',
            'option_text' => 'Jawaban salah',
            'is_correct' => false,
        ]);

        return $question;
    }

    private function createQuiz(array $overrides = []): Quiz
    {
        return Quiz::create(array_merge([
            'teacher_id' => $this->guru->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'title' => 'Kuis Remedial',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc' => 100,
            'weight_essay' => 0,
            'status' => 'closed',
        ], $overrides));
    }
}
