<?php

namespace Tests\Feature;

use App\Models\AttemptQuestion;
use App\Models\EssayGrade;
use App\Models\LoginBanner;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\StudentAnswer;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolePageSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private User $siswa;

    private SchoolClass $class;

    private Subject $subject;

    private Quiz $gradedQuiz;

    private Quiz $freshQuiz;

    private Quiz $inProgressQuiz;

    private Question $mcQuestion;

    private QuestionOption $correctOption;

    private QuizAttempt $gradedAttempt;

    private QuizAttempt $inProgressAttempt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027']);
        $this->subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);

        $this->admin = $this->makeUser('Admin Sekolah', 'admin-smoke', 'admin');
        $this->guru = $this->makeUser('Guru Pengampu', 'guru-smoke', 'guru');
        $this->siswa = $this->makeUser('Siswa Uji', 'siswa-smoke', 'siswa');

        StudentClass::create(['class_id' => $this->class->id, 'student_id' => $this->siswa->id]);

        // Kuis yang sudah selesai dinilai, lengkap dengan jawaban PG dan esai.
        $this->gradedQuiz = $this->makeQuiz('Kuis Sudah Dinilai');
        [$this->mcQuestion, $essay, $this->correctOption] = $this->attachQuestions($this->gradedQuiz);

        $this->gradedAttempt = QuizAttempt::create([
            'quiz_id' => $this->gradedQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(45),
            'status' => 'completed',
            'mc_score' => 50,
            'essay_score' => 40,
            'final_score' => 90,
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(45),
        ]);

        StudentAnswer::create([
            'quiz_attempt_id' => $this->gradedAttempt->id,
            'question_id' => $this->mcQuestion->id,
            'selected_option_id' => $this->correctOption->id,
            'is_correct' => true,
            'score_earned' => 50,
        ]);

        $essayAnswer = StudentAnswer::create([
            'quiz_attempt_id' => $this->gradedAttempt->id,
            'question_id' => $essay->id,
            'essay_answer' => 'HTML untuk struktur halaman.',
            'score_earned' => 40,
            'is_correct' => true,
        ]);

        EssayGrade::create([
            'student_answer_id' => $essayAnswer->id,
            'teacher_id' => $this->guru->id,
            'score' => 40,
            'teacher_feedback' => 'Baik.',
            'graded_at' => now()->subMinutes(40),
        ]);

        // Kuis yang belum pernah dikerjakan siswa.
        $this->freshQuiz = $this->makeQuiz('Kuis Belum Dikerjakan');
        $this->attachQuestions($this->freshQuiz);

        // Kuis yang sedang dikerjakan siswa.
        $this->inProgressQuiz = $this->makeQuiz('Kuis Sedang Dikerjakan');
        [$mc2, $essay2] = $this->attachQuestions($this->inProgressQuiz);

        $this->inProgressAttempt = QuizAttempt::create([
            'quiz_id' => $this->inProgressQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(10),
            'status' => 'in_progress',
            'is_in_fullscreen' => true,
            'violation_count' => 0,
            'last_activity_at' => now()->subSeconds(10),
        ]);

        AttemptQuestion::create([
            'quiz_attempt_id' => $this->inProgressAttempt->id,
            'question_id' => $mc2->id,
            'display_order' => 1,
            'option_order' => $mc2->options()->pluck('id')->all(),
        ]);

        AttemptQuestion::create([
            'quiz_attempt_id' => $this->inProgressAttempt->id,
            'question_id' => $essay2->id,
            'display_order' => 2,
            'option_order' => [],
        ]);
    }

    public function test_admin_pages_render_without_errors(): void
    {
        $banner = LoginBanner::create([
            'title' => 'Banner Uji',
            'subtitle' => 'Selamat datang',
            'tag' => 'Info',
            'image_ratio' => '16:9',
            'order' => 1,
            'is_active' => true,
        ]);

        foreach ([
            route('admin.dashboard'),
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.users.edit', $this->guru),
            route('admin.classes.index'),
            route('admin.classes.create'),
            route('admin.classes.edit', $this->class),
            route('admin.enrollments.index'),
            route('admin.subjects.index'),
            route('admin.subjects.create'),
            route('admin.subjects.edit', $this->subject),
            route('admin.banners.index'),
            route('admin.banners.create'),
            route('admin.banners.edit', $banner),
            route('admin.settings.contact.edit'),
            route('account.edit'),
        ] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_guru_pages_render_without_errors(): void
    {
        foreach ([
            route('guru.dashboard'),
            route('guru.quizzes.index'),
            route('guru.quizzes.create'),
            route('guru.quizzes.show', $this->gradedQuiz),
            route('guru.quizzes.edit', $this->gradedQuiz),
            route('guru.quizzes.questions.create', $this->freshQuiz),
            route('guru.quizzes.questions.bulk-edit', $this->gradedQuiz),
            route('guru.quizzes.questions.import', $this->freshQuiz),
            route('guru.statistics.index'),
            route('guru.bank.index'),
            route('guru.quizzes.attempts.index', $this->gradedQuiz),
            route('guru.quizzes.live', $this->gradedQuiz),
            route('guru.quizzes.live.data', $this->gradedQuiz),
            route('guru.quizzes.recap', $this->gradedQuiz),
            route('guru.quizzes.recap.print', $this->gradedQuiz),
            route('guru.attempts.grade', $this->gradedAttempt),
            route('guru.attempts.scores.edit', $this->gradedAttempt),
            route('guru.questions.edit', $this->mcQuestion),
            route('account.edit'),
        ] as $url) {
            $this->actingAs($this->guru)->get($url)->assertOk();
        }
    }

    public function test_siswa_pages_render_without_errors(): void
    {
        foreach (['available', 'in_progress', 'upcoming', 'completed'] as $tab) {
            $this->actingAs($this->siswa)
                ->get(route('siswa.quizzes.index', ['tab' => $tab]))
                ->assertOk();
        }

        foreach ([
            route('siswa.dashboard'),
            route('siswa.results.index'),
            route('siswa.results.index', ['status' => 'graded']),
            route('siswa.results.index', ['status' => 'pending']),
            route('siswa.statistics.index'),
            route('siswa.schedule.index'),
            route('siswa.remedial.index'),
            route('siswa.quizzes.show', $this->freshQuiz),
            route('siswa.attempts.take', $this->inProgressAttempt),
            route('siswa.attempts.result', $this->gradedAttempt),
            route('account.edit'),
        ] as $url) {
            $this->actingAs($this->siswa)->get($url)->assertOk();
        }
    }

    private function makeUser(string $name, string $username, string $role): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeQuiz(string $title): Quiz
    {
        return Quiz::create([
            'teacher_id' => $this->guru->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'title' => $title,
            'instructions' => 'Kerjakan dengan teliti.',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc' => 50,
            'weight_essay' => 50,
            'status' => 'published',
            'show_result' => true,
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'require_fullscreen' => true,
            'max_violations' => 3,
        ]);
    }

    /**
     * @return array{0: Question, 1: Question, 2: QuestionOption}
     */
    private function attachQuestions(Quiz $quiz): array
    {
        $mc = Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Ibu kota Indonesia adalah?',
            'score_weight' => 50,
        ]);

        $correct = QuestionOption::create([
            'question_id' => $mc->id,
            'option_label' => 'A',
            'option_text' => 'Jakarta',
            'is_correct' => true,
        ]);

        QuestionOption::create([
            'question_id' => $mc->id,
            'option_label' => 'B',
            'option_text' => 'Bandung',
            'is_correct' => false,
        ]);

        $essay = Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'question_text' => 'Jelaskan konsep pemrograman web.',
            'score_weight' => 50,
            'grading_guidelines' => 'Sebutkan HTML, CSS, JS.',
        ]);

        return [$mc, $essay, $correct];
    }
}
