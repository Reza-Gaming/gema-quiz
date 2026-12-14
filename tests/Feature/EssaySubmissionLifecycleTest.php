<?php

namespace Tests\Feature;

use App\Models\EssayGrade;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\StudentClass;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EssaySubmissionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_timed_out_attempt_with_only_blank_essays_is_completed_with_zero_score(): void
    {
        [$teacher, $student, $quiz, $questions] = $this->createQuizWithTwoEssayQuestions();
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(31),
            'status' => 'in_progress',
            'is_in_fullscreen' => false,
            'violation_count' => 0,
        ]);

        foreach ($questions as $question) {
            StudentAnswer::create([
                'quiz_attempt_id' => $attempt->id,
                'question_id' => $question->id,
                'essay_answer' => '',
            ]);
        }

        $this->actingAs($student)
            ->get(route('siswa.attempts.take', $attempt))
            ->assertRedirect(route('siswa.attempts.result', $attempt));

        $attempt->refresh();
        $this->assertSame('completed', $attempt->status);
        $this->assertNotNull($attempt->submitted_at);
        $this->assertSame(0.0, (float) $attempt->essay_score);
        $this->assertSame(0.0, (float) $attempt->final_score);
    }

    public function test_grading_answered_essays_completes_attempt_when_other_essays_are_blank(): void
    {
        [$teacher, $student, $quiz, $questions] = $this->createQuizWithTwoEssayQuestions();
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'started_at' => now(),
            'status' => 'in_progress',
            'is_in_fullscreen' => false,
            'violation_count' => 0,
        ]);

        $answeredEssay = StudentAnswer::create([
            'quiz_attempt_id' => $attempt->id,
            'question_id' => $questions[0]->id,
            'essay_answer' => 'Jawaban esai tersimpan.',
        ]);
        StudentAnswer::create([
            'quiz_attempt_id' => $attempt->id,
            'question_id' => $questions[1]->id,
            'essay_answer' => '',
        ]);

        $this->actingAs($student)
            ->post(route('siswa.attempts.submit', $attempt))
            ->assertRedirect(route('siswa.attempts.result', $attempt));

        $this->assertDatabaseHas('student_answers', [
            'id' => $answeredEssay->id,
            'essay_answer' => 'Jawaban esai tersimpan.',
        ]);
        $this->assertSame('grading_pending', $attempt->fresh()->status);

        $this->actingAs($teacher)
            ->get(route('guru.quizzes.live', $quiz))
            ->assertOk()
            ->assertSee('s.needs_essay_grading', false);

        $this->actingAs($teacher)
            ->getJson(route('guru.quizzes.live.data', $quiz))
            ->assertJsonPath('students.0.needs_essay_grading', true);

        $this->actingAs($teacher)
            ->get(route('guru.attempts.grade', $attempt))
            ->assertOk()
            ->assertSee('Jawaban esai tersimpan.');

        $this->actingAs($teacher)
            ->post(route('guru.attempts.grade.save', $attempt), [
                'grades' => [
                    [
                        'answer_id' => $answeredEssay->id,
                        'score' => 8,
                        'feedback' => 'Baik.',
                    ],
                ],
            ])
            ->assertRedirect(route('guru.quizzes.attempts.index', $quiz));

        $attempt->refresh();
        $this->assertSame('completed', $attempt->status);
        $this->assertSame(40.0, (float) $attempt->essay_score);
        $this->assertSame(40.0, (float) $attempt->final_score);
        $this->assertDatabaseHas('essay_grades', [
            'student_answer_id' => $answeredEssay->id,
            'score' => 8,
        ]);
        $this->actingAs($teacher)
            ->getJson(route('guru.quizzes.live.data', $quiz))
            ->assertJsonPath('students.0.needs_essay_grading', false);

        $this->actingAs($teacher)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertDontSee(route('guru.attempts.grade', $attempt));
    }

    public function test_dashboard_reconciles_legacy_pending_attempts_with_only_graded_or_blank_essays(): void
    {
        [$teacher, $student, $quiz, $questions] = $this->createQuizWithTwoEssayQuestions();
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now(),
            'status' => 'grading_pending',
            'is_in_fullscreen' => false,
            'violation_count' => 0,
        ]);
        $answeredEssay = StudentAnswer::create([
            'quiz_attempt_id' => $attempt->id,
            'question_id' => $questions[0]->id,
            'essay_answer' => 'Jawaban yang sudah dinilai.',
        ]);
        StudentAnswer::create([
            'quiz_attempt_id' => $attempt->id,
            'question_id' => $questions[1]->id,
            'essay_answer' => '',
        ]);
        EssayGrade::create([
            'student_answer_id' => $answeredEssay->id,
            'teacher_id' => $teacher->id,
            'score' => 8,
            'graded_at' => now(),
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertDontSee(route('guru.attempts.grade', $attempt));

        $this->assertSame('completed', $attempt->fresh()->status);
        $this->assertSame(40.0, (float) $attempt->fresh()->final_score);
    }

    /**
     * @return array{User, User, Quiz, Collection<int, Question>}
     */
    private function createQuizWithTwoEssayQuestions(): array
    {
        $schoolClass = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => '2026/2027',
        ]);
        $subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);
        $teacher = $this->createUser('guru', 'guru1', 'Budi Guru');
        $student = $this->createUser('siswa', 'siswa1', 'Ahmad Siswa');
        $quiz = Quiz::create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'class_id' => $schoolClass->id,
            'title' => 'Ujian Esai',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 30,
            'weight_mc' => 0,
            'weight_essay' => 100,
            'status' => 'published',
        ]);
        StudentClass::create([
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
        ]);

        $questions = collect([1, 2])->map(fn (int $number) => Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'question_text' => "Pertanyaan esai {$number}",
            'score_weight' => 10,
        ]));

        return [$teacher, $student, $quiz, $questions];
    }

    private function createUser(string $role, string $username, string $name): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => null,
            'password' => Hash::make('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
