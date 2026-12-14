<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDeletionGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private SchoolClass $class;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Sekolah',
            'username' => 'admin-hapus',
            'email' => 'admin-hapus@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->class = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => '2026/2027',
        ]);

        $this->subject = Subject::create([
            'code' => 'PWPB',
            'name' => 'Pemrograman Web',
        ]);
    }

    public function test_class_with_students_cannot_be_deleted(): void
    {
        $student = User::create([
            'name' => 'Siswa Kelas',
            'username' => 'siswa-kelas',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        StudentClass::create([
            'class_id' => $this->class->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.classes.destroy', $this->class))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('classes', ['id' => $this->class->id]);
    }

    public function test_class_used_by_quiz_cannot_be_deleted(): void
    {
        $this->createQuiz();

        $this->actingAs($this->admin)
            ->delete(route('admin.classes.destroy', $this->class))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('classes', ['id' => $this->class->id]);
    }

    public function test_subject_used_by_quiz_cannot_be_deleted(): void
    {
        $this->createQuiz();

        $this->actingAs($this->admin)
            ->delete(route('admin.subjects.destroy', $this->subject))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('subjects', ['id' => $this->subject->id]);
    }

    public function test_teacher_with_quizzes_cannot_be_deleted(): void
    {
        $quiz = $this->createQuiz();

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $quiz->teacher))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $quiz->teacher_id]);
    }

    private function createQuiz(): Quiz
    {
        $teacher = User::create([
            'name' => 'Guru Pemilik Kuis',
            'username' => 'guru-pemilik-kuis',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $quiz = Quiz::create([
            'teacher_id' => $teacher->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'title' => 'Kuis dengan Data',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'status' => 'draft',
        ]);

        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal contoh.',
            'score_weight' => 10,
        ]);

        return $quiz;
    }
}
