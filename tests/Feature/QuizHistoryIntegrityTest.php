<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QuizHistoryIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Quiz $quiz;

    private Question $question;

    protected function setUp(): void
    {
        parent::setUp();

        $class = SchoolClass::create(['name' => 'XI RPL 1', 'academic_year' => '2026/2027']);
        $subject = Subject::create(['code' => 'PBO', 'name' => 'Pemrograman Berorientasi Objek']);

        $this->guru = User::create([
            'name' => 'Guru Integritas',
            'username' => 'guru-integritas',
            'email' => 'guru-integritas@example.test',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $siswa = User::create([
            'name' => 'Siswa Integritas',
            'username' => 'siswa-integritas',
            'nis' => '20261001',
            'email' => 'siswa-integritas@example.test',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        StudentClass::create(['class_id' => $class->id, 'student_id' => $siswa->id]);

        $this->quiz = Quiz::create([
            'teacher_id' => $this->guru->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'title' => 'Kuis Integritas Nilai',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc' => 100,
            'weight_essay' => 0,
            'status' => 'published',
        ]);

        $this->question = Question::create([
            'quiz_id' => $this->quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Manakah yang termasuk paradigma OOP?',
            'score_weight' => 100,
        ]);

        foreach (['Pewarisan', 'Perulangan'] as $index => $text) {
            QuestionOption::create([
                'question_id' => $this->question->id,
                'option_label' => chr(65 + $index),
                'option_text' => $text,
                'is_correct' => $index === 0,
            ]);
        }

        QuizAttempt::create([
            'quiz_id' => $this->quiz->id,
            'student_id' => $siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 100,
            'essay_score' => 0,
            'final_score' => 100,
            'is_in_fullscreen' => false,
            'violation_count' => 0,
            'last_activity_at' => now()->subMinutes(30),
        ]);
    }

    public function test_score_report_tables_display_student_nis_instead_of_username(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap', $this->quiz))
            ->assertOk()
            ->assertSee('20261001')
            ->assertDontSee('siswa-integritas');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.recap.print', $this->quiz))
            ->assertOk()
            ->assertSee('20261001')
            ->assertDontSee('siswa-integritas');
    }

    public function test_question_cannot_be_added_after_quiz_has_attempts(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.create', $this->quiz))
            ->assertRedirect(route('guru.quizzes.show', $this->quiz))
            ->assertSessionHas('error');

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.store', $this->quiz), [
                'type' => 'essay',
                'question_text' => 'Soal baru setelah ujian.',
            ])
            ->assertRedirect(route('guru.quizzes.show', $this->quiz))
            ->assertSessionHas('error');

        $this->assertSame(1, $this->quiz->questions()->count());
    }

    public function test_question_cannot_be_deleted_after_quiz_has_attempts(): void
    {
        $this->actingAs($this->guru)
            ->delete(route('guru.questions.destroy', $this->question))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('questions', ['id' => $this->question->id]);
    }

    public function test_answer_options_cannot_change_after_quiz_has_attempts_but_text_can(): void
    {
        $this->actingAs($this->guru)
            ->put(route('guru.questions.update', $this->question), [
                'question_text' => 'Manakah yang termasuk paradigma OOP?',
                'options' => ['Pewarisan', 'Percabangan'],
                'correct_option_index' => 0,
            ])
            ->assertSessionHasErrors('question_text');

        $this->assertDatabaseHas('question_options', [
            'question_id' => $this->question->id,
            'option_text' => 'Perulangan',
        ]);

        $this->actingAs($this->guru)
            ->put(route('guru.questions.update', $this->question), [
                'question_text' => 'Manakah contoh penerapan paradigma OOP?',
                'options' => ['Pewarisan', 'Perulangan'],
                'correct_option_index' => 0,
            ])
            ->assertRedirect(route('guru.quizzes.show', $this->quiz))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('questions', [
            'id' => $this->question->id,
            'question_text' => 'Manakah contoh penerapan paradigma OOP?',
        ]);

        // Opsi tidak dibuat ulang, jadi relasi jawaban siswa tetap utuh.
        $this->assertSame(2, $this->question->options()->count());
    }

    public function test_question_weights_cannot_change_after_quiz_has_attempts(): void
    {
        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.weights', $this->quiz), [
                'weight_mc' => 60,
                'weight_essay' => 40,
            ])
            ->assertSessionHasErrors('weight_mc');

        $this->quiz->refresh();
        $this->assertSame(100, $this->quiz->weight_mc);
        $this->assertSame(0, $this->quiz->weight_essay);
    }
}
