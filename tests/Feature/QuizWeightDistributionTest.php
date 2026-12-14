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

class QuizWeightDistributionTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Quiz $quiz;

    private ClassSubject $classSubject;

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

        $this->classSubject = ClassSubject::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => Semester::current()->id,
        ]);

        $this->quiz = Quiz::create([
            'teacher_id'       => $this->guru->id,
            'subject_id'       => $subject->id,
            'class_id'         => $class->id,
            'title'            => 'Kuis Pembagian Bobot',
            'start_time'       => now()->subHour(),
            'end_time'         => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc'        => 40,
            'weight_essay'     => 60,
            'status'           => 'draft',
        ]);

        Question::create([
            'quiz_id'       => $this->quiz->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Soal PG 1',
            'score_weight'  => 10,
        ]);

        Question::create([
            'quiz_id'       => $this->quiz->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Soal PG 2',
            'score_weight'  => 10,
        ]);

        Question::create([
            'quiz_id'       => $this->quiz->id,
            'type'          => 'essay',
            'question_text' => 'Soal esai 1',
            'score_weight'  => 30,
        ]);
    }

    public function test_guru_can_update_weights_from_quiz_detail_page(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.show', $this->quiz))
            ->assertOk()
            ->assertSee('Pembagian Bobot Nilai')
            ->assertSee(route('guru.quizzes.weights', $this->quiz), false);

        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.weights', $this->quiz), [
                'weight_mc'    => 60,
                'weight_essay' => 40,
            ])
            ->assertRedirect(route('guru.quizzes.show', $this->quiz))
            ->assertSessionHas('success');

        $this->assertSame(60, $this->quiz->fresh()->weight_mc);
        $this->assertSame(40, $this->quiz->fresh()->weight_essay);

        $questions = Question::where('quiz_id', $this->quiz->id)->get();

        $this->assertSame(60.0, (float) $questions->where('type', 'multiple_choice')->sum('score_weight'));
        $this->assertSame(40.0, (float) $questions->where('type', 'essay')->sum('score_weight'));
        $this->assertSame(100.0, (float) $questions->sum('score_weight'));

        foreach ($questions->where('type', 'multiple_choice') as $question) {
            $this->assertSame(30.0, (float) $question->score_weight);
        }

        $this->assertSame(40.0, (float) $questions->firstWhere('type', 'essay')->score_weight);
    }

    public function test_weight_update_rejects_total_other_than_100(): void
    {
        $this->actingAs($this->guru)
            ->patch(route('guru.quizzes.weights', $this->quiz), [
                'weight_mc'    => 70,
                'weight_essay' => 20,
            ])
            ->assertSessionHasErrors('weight_mc');

        $this->assertSame(40, $this->quiz->fresh()->weight_mc);
        $this->assertSame(60, $this->quiz->fresh()->weight_essay);
    }

    public function test_quiz_creation_does_not_require_weight_fields(): void
    {
        $this->actingAs($this->guru)->post(route('guru.quizzes.store'), [
            'class_subject_id' => $this->classSubject->id,
            'title'            => 'Kuis Tanpa Bobot di Form',
            'start_time'       => now()->subHour()->format('Y-m-d H:i:s'),
            'end_time'         => now()->addHour()->format('Y-m-d H:i:s'),
            'duration_minutes' => 60,
        ])->assertRedirect();

        $quiz = Quiz::where('title', 'Kuis Tanpa Bobot di Form')->firstOrFail();

        $this->assertSame(50, $quiz->weight_mc);
        $this->assertSame(50, $quiz->weight_essay);
    }
}
