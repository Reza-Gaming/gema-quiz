<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QuestionBankPickerTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $otherGuru;

    private SchoolClass $class;

    private Subject $subject;

    private ClassSubject $classSubject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::create(['name' => 'XI RPL 1', 'academic_year' => '2026/2027']);
        $this->subject = Subject::create(['code' => 'BD', 'name' => 'Basis Data']);

        $this->guru = User::create([
            'name' => 'Guru Basis Data',
            'username' => 'guru-bank',
            'email' => 'guru-bank@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->otherGuru = User::create([
            'name' => 'Guru Lain',
            'username' => 'guru-lain',
            'email' => 'guru-lain@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->classSubject = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => Semester::current()->id,
        ]);
    }

    public function test_quiz_detail_and_bank_picker_show_available_questions(): void
    {
        $target = $this->createQuiz(['title' => 'Kuis Tujuan']);
        $source = $this->createQuiz(['title' => 'Kuis Sumber']);
        $secondSource = $this->createQuiz(['title' => 'Kuis Sumber Dua']);
        $other = $this->createQuiz(['title' => 'Kuis Guru Lain', 'teacher_id' => $this->otherGuru->id]);

        $this->createQuestion($target, ['question_text' => 'Soal yang sudah ada di kuis tujuan.']);
        $this->createQuestion($source, ['question_text' => 'Soal bank sumber yang bisa dipilih.']);
        $this->createQuestion($secondSource, ['question_text' => 'Soal dari kuis sumber kedua.']);
        $this->createQuestion($other, ['question_text' => 'Soal rahasia guru lain.']);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $target))
            ->assertOk()
            ->assertSee('Dari Bank Soal')
            ->assertSee(route('guru.quizzes.questions.bank', $target), false);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.bank', $target))
            ->assertOk()
            ->assertSee('Tambah Soal dari Bank Soal')
            ->assertSee('Asal kuis')
            ->assertSee('name="quiz_id"', false)
            ->assertDontSee('name="difficulty"', false)
            ->assertSee('Kuis Sumber Dua')
            ->assertSee('Soal bank sumber yang bisa dipilih.')
            ->assertSee('Soal dari kuis sumber kedua.')
            ->assertDontSee('Soal yang sudah ada di kuis tujuan.')
            ->assertDontSee('Soal rahasia guru lain.');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.bank', ['quiz' => $target, 'quiz_id' => $source->id]))
            ->assertOk()
            ->assertSee('Soal bank sumber yang bisa dipilih.')
            ->assertDontSee('Soal dari kuis sumber kedua.');
    }

    public function test_teacher_can_copy_selected_bank_questions_and_weights_are_balanced(): void
    {
        $target = $this->createQuiz([
            'title' => 'Kuis Tujuan',
            'weight_mc' => 50,
            'weight_essay' => 50,
        ]);
        $existing = $this->createQuestion($target, [
            'question_text' => 'Soal lama PG.',
            'score_weight' => 50,
        ]);

        $source = $this->createQuiz([
            'title' => 'Kuis Sumber',
            'weight_mc' => 100,
            'weight_essay' => 0,
        ]);

        $mc = Question::create([
            'quiz_id' => $source->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal PG dari bank.',
            'topic' => 'SQL',
            'difficulty' => 'easy',
            'score_weight' => 40,
        ]);
        $mc->options()->create(['option_label' => 'A', 'option_text' => 'SELECT', 'is_correct' => true]);
        $mc->options()->create(['option_label' => 'B', 'option_text' => 'DELETE', 'is_correct' => false]);

        $essay = Question::create([
            'quiz_id' => $source->id,
            'type' => 'essay',
            'question_text' => 'Soal esai dari bank.',
            'score_weight' => 60,
            'grading_guidelines' => 'Sebutkan minimal dua contoh.',
            'rubric' => [
                ['criterion' => 'Definisi tepat', 'points' => 60],
                ['criterion' => 'Contoh sesuai', 'points' => 40],
            ],
        ]);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.bank.copy', $target), [
                'question_ids' => [$mc->id, $essay->id],
            ])
            ->assertRedirect(route('guru.quizzes.show', $target).'#questions')
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertSame(3, $target->questions()->count());

        $copiedMc = $target->questions()->where('question_text', 'Soal PG dari bank.')->firstOrFail();
        $this->assertSame('SQL', $copiedMc->topic);
        $this->assertSame('easy', $copiedMc->difficulty);
        $this->assertCount(2, $copiedMc->options);
        $this->assertTrue($copiedMc->options->firstWhere('option_text', 'SELECT')->is_correct);

        $copiedEssay = $target->questions()->where('question_text', 'Soal esai dari bank.')->firstOrFail();
        $this->assertSame('Sebutkan minimal dua contoh.', $copiedEssay->grading_guidelines);
        $this->assertCount(2, $copiedEssay->rubric);

        $this->assertEquals(25.0, (float) $existing->fresh()->score_weight);
        $this->assertEquals(25.0, (float) $copiedMc->fresh()->score_weight);
        $this->assertEquals(50.0, (float) $copiedEssay->fresh()->score_weight);
    }

    public function test_teacher_cannot_copy_question_owned_by_another_teacher(): void
    {
        $target = $this->createQuiz(['title' => 'Kuis Tujuan']);
        $otherQuiz = $this->createQuiz([
            'teacher_id' => $this->otherGuru->id,
            'title' => 'Kuis Guru Lain',
        ]);
        $question = $this->createQuestion($otherQuiz, ['question_text' => 'Soal guru lain.']);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.bank.copy', $target), [
                'question_ids' => [$question->id],
            ])
            ->assertForbidden();

        $this->assertSame(0, $target->questions()->count());
    }

    public function test_bank_picker_requires_at_least_one_question(): void
    {
        $target = $this->createQuiz(['title' => 'Kuis Tujuan']);

        $this->actingAs($this->guru)
            ->post(route('guru.quizzes.questions.bank.copy', $target), [
                'question_ids' => [],
            ])
            ->assertSessionHasErrors('question_ids');
    }

    public function test_teacher_cannot_open_bank_picker_for_another_teachers_quiz(): void
    {
        $otherQuiz = $this->createQuiz([
            'teacher_id' => $this->otherGuru->id,
            'title' => 'Kuis Milik Guru Lain',
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.questions.bank', $otherQuiz))
            ->assertForbidden();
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
            'status' => 'draft',
        ], $overrides));
    }

    private function createQuestion(Quiz $quiz, array $overrides = []): Question
    {
        return Question::create(array_merge([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal contoh.',
            'score_weight' => 50,
        ], $overrides));
    }
}
