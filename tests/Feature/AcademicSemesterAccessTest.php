<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\ClassSubject;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcademicSemesterAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_enrollment_is_preserved_independently_for_each_semester(): void
    {
        $activeSemester = Semester::current();
        $nextSemester = Semester::where('academic_year_id', $activeSemester->academic_year_id)
            ->whereKeyNot($activeSemester->id)
            ->firstOrFail();
        $firstClass = $this->makeClass($activeSemester->academicYear, 'X RPL 1');
        $nextClass = $this->makeClass($activeSemester->academicYear, 'XI RPL 1');
        $student = $this->makeStudent();

        ClassEnrollment::create([
            'student_id' => $student->id,
            'class_id' => $firstClass->id,
            'semester_id' => $activeSemester->id,
        ]);
        ClassEnrollment::create([
            'student_id' => $student->id,
            'class_id' => $nextClass->id,
            'semester_id' => $nextSemester->id,
        ]);

        $this->assertSame(
            $firstClass->id,
            $student->classEnrollments()->where('semester_id', $activeSemester->id)->value('class_id')
        );
        $this->assertSame(
            $nextClass->id,
            $student->classEnrollments()->where('semester_id', $nextSemester->id)->value('class_id')
        );
    }

    public function test_student_quiz_list_only_shows_active_semester_and_enrolled_class_quizzes(): void
    {
        $activeSemester = Semester::current();
        $nextSemester = Semester::where('academic_year_id', $activeSemester->academic_year_id)
            ->whereKeyNot($activeSemester->id)
            ->firstOrFail();
        $activeClass = $this->makeClass($activeSemester->academicYear, 'X RPL 1');
        $otherClass = $this->makeClass($activeSemester->academicYear, 'X RPL 2');
        $student = $this->makeStudent();
        $teacher = User::create([
            'name' => 'Guru Semester',
            'username' => 'guru-semester',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);
        $subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);

        ClassEnrollment::create([
            'student_id' => $student->id,
            'class_id' => $activeClass->id,
            'semester_id' => $activeSemester->id,
        ]);

        $activeAssignment = ClassSubject::create([
            'class_id' => $activeClass->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'semester_id' => $activeSemester->id,
        ]);
        $previousSemesterAssignment = ClassSubject::create([
            'class_id' => $activeClass->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'semester_id' => $nextSemester->id,
        ]);
        $otherClassAssignment = ClassSubject::create([
            'class_id' => $otherClass->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'semester_id' => $activeSemester->id,
        ]);

        $this->makeQuiz($activeAssignment, 'Kuis Semester Aktif');
        $this->makeQuiz($previousSemesterAssignment, 'Kuis Semester Lain');
        $this->makeQuiz($otherClassAssignment, 'Kuis Kelas Lain');

        $this->actingAs($student)
            ->get(route('siswa.quizzes.index'))
            ->assertOk()
            ->assertSee('Kuis Semester Aktif')
            ->assertDontSee('Kuis Semester Lain')
            ->assertDontSee('Kuis Kelas Lain');
    }

    public function test_student_results_are_filtered_by_selected_semester(): void
    {
        $activeSemester = Semester::current();
        $previousSemester = Semester::where('academic_year_id', $activeSemester->academic_year_id)
            ->where('id', '!=', $activeSemester->id)
            ->firstOrFail();
        $class = $this->makeClass($activeSemester->academicYear, 'X RPL 1');
        $student = $this->makeStudent();
        $teacher = User::create([
            'name' => 'Guru Semester',
            'username' => 'guru-semester',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);
        $subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);
        $activeAssignment = ClassSubject::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'semester_id' => $activeSemester->id,
        ]);
        $previousAssignment = ClassSubject::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'semester_id' => $previousSemester->id,
        ]);
        $activeQuiz = $this->makeQuiz($activeAssignment, 'Kuis Semester Aktif');
        $previousQuiz = $this->makeQuiz($previousAssignment, 'Kuis Semester Sebelumnya');

        foreach ([[$activeQuiz, 95], [$previousQuiz, 35]] as [$quiz, $score]) {
            QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $student->id,
                'attempt_number' => 1,
                'started_at' => now()->subHour(),
                'submitted_at' => now()->subMinutes(30),
                'status' => 'completed',
                'final_score' => $score,
            ]);
        }

        $this->actingAs($student)
            ->get(route('siswa.results.index'))
            ->assertOk()
            ->assertSee('95,0')
            ->assertViewHas('attempts', fn ($attempts) => $attempts->total() === 1
                && $attempts->first()->quiz->title === 'Kuis Semester Aktif');

        $this->actingAs($student)
            ->get(route('siswa.results.index', ['semester_id' => $previousSemester->id]))
            ->assertOk()
            ->assertSee('35,0')
            ->assertViewHas('attempts', fn ($attempts) => $attempts->total() === 1
                && $attempts->first()->quiz->title === 'Kuis Semester Sebelumnya');
    }

    public function test_teacher_report_uses_the_quiz_semester_roster(): void
    {
        $activeSemester = Semester::current();
        $previousSemester = Semester::where('academic_year_id', $activeSemester->academic_year_id)
            ->where('id', '!=', $activeSemester->id)
            ->firstOrFail();
        $class = $this->makeClass($activeSemester->academicYear, 'X RPL 1');
        $activeStudent = $this->makeStudent();
        $previousStudent = $this->makeStudent('Siswa Semester Lalu', 'siswa-semester-lalu');
        $teacher = User::create([
            'name' => 'Guru Semester',
            'username' => 'guru-semester',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);
        $subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);
        ClassEnrollment::create([
            'student_id' => $activeStudent->id,
            'class_id' => $class->id,
            'semester_id' => $activeSemester->id,
        ]);
        ClassEnrollment::create([
            'student_id' => $previousStudent->id,
            'class_id' => $class->id,
            'semester_id' => $previousSemester->id,
        ]);
        $assignment = ClassSubject::create([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'semester_id' => $activeSemester->id,
        ]);
        $quiz = $this->makeQuiz($assignment, 'Laporan Semester Aktif');

        $this->actingAs($teacher)
            ->get(route('guru.quizzes.recap', $quiz))
            ->assertOk()
            ->assertSee($activeStudent->name)
            ->assertDontSee($previousStudent->name)
            ->assertSee($activeSemester->name)
            ->assertSee('1 siswa kelas');
    }

    private function makeClass(AcademicYear $academicYear, string $name): SchoolClass
    {
        return SchoolClass::create([
            'name' => $name,
            'academic_year_id' => $academicYear->id,
        ]);
    }

    private function makeStudent(string $name = 'Siswa Semester', string $username = 'siswa-semester'): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
    }

    private function makeQuiz(ClassSubject $assignment, string $title): Quiz
    {
        return Quiz::create([
            'teacher_id' => $assignment->teacher_id,
            'subject_id' => $assignment->subject_id,
            'class_id' => $assignment->class_id,
            'class_subject_id' => $assignment->id,
            'title' => $title,
            'start_time' => now()->subMinute(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc' => 50,
            'weight_essay' => 50,
            'status' => 'published',
        ]);
    }
}
