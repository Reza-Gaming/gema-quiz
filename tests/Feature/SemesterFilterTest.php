<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\ClassSubject;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SemesterFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private SchoolClass $class;

    private Subject $subject;

    private Semester $activeSemester;

    private Semester $oldSemester;

    private ClassSubject $activeClassSubject;

    private ClassSubject $oldClassSubject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027']);
        $this->subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);

        $this->guru = User::create([
            'name' => 'Budi Guru',
            'username' => 'guru-semester',
            'email' => 'guru-semester@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->siswa = User::create([
            'name' => 'Ahmad Siswa',
            'username' => 'siswa-semester',
            'email' => 'siswa-semester@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        StudentClass::create(['student_id' => $this->siswa->id, 'class_id' => $this->class->id]);

        $this->activeSemester = Semester::current();

        $oldYear = AcademicYear::create([
            'name' => '2025/2026',
            'starts_on' => '2025-07-01',
            'ends_on' => '2026-06-30',
            'is_active' => false,
        ]);
        $this->oldSemester = Semester::create([
            'academic_year_id' => $oldYear->id,
            'name' => 'Genap',
            'starts_on' => '2026-01-05',
            'ends_on' => '2026-06-30',
            'is_active' => false,
        ]);

        ClassEnrollment::create([
            'student_id' => $this->siswa->id,
            'class_id' => $this->class->id,
            'semester_id' => $this->oldSemester->id,
        ]);

        $this->activeClassSubject = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $this->activeSemester->id,
        ]);
        $this->oldClassSubject = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $this->oldSemester->id,
        ]);
    }

    public function test_teacher_pages_default_to_active_semester_and_can_switch_periods(): void
    {
        $activeQuiz = $this->createQuiz('Kuis Semester Aktif', $this->activeClassSubject);
        $oldQuiz = $this->createQuiz('Kuis Semester Lama', $this->oldClassSubject);

        $activeQuestion = $this->attachQuestion($activeQuiz, 'Soal semester aktif');
        $oldQuestion = $this->attachQuestion($oldQuiz, 'Soal semester lama');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index'))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->activeSemester->id)
            ->assertSee('Kuis Semester Aktif')
            ->assertDontSee('Kuis Semester Lama');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index', ['semester_id' => $this->oldSemester->id]))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->oldSemester->id)
            ->assertSee('Kuis Semester Lama')
            ->assertDontSee('Kuis Semester Aktif');

        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index', ['semester_id' => '']))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', null)
            ->assertSee('Kuis Semester Aktif')
            ->assertSee('Kuis Semester Lama');

        $this->actingAs($this->guru)
            ->get(route('guru.bank.index'))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->activeSemester->id)
            ->assertSee($activeQuestion->question_text)
            ->assertDontSee($oldQuestion->question_text);

        $this->actingAs($this->guru)
            ->get(route('guru.bank.index', ['semester_id' => $this->oldSemester->id]))
            ->assertOk()
            ->assertSee($oldQuestion->question_text)
            ->assertDontSee($activeQuestion->question_text);

        $this->actingAs($this->guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->activeSemester->id)
            ->assertViewHas('stats', fn (array $stats) => $stats['total_quizzes'] === 1);

        $this->actingAs($this->guru)
            ->get(route('guru.dashboard', ['semester_id' => $this->oldSemester->id]))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->oldSemester->id)
            ->assertViewHas('stats', fn (array $stats) => $stats['total_quizzes'] === 1);

        $this->actingAs($this->guru)
            ->get(route('guru.dashboard', ['semester_id' => '']))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', null)
            ->assertViewHas('stats', fn (array $stats) => $stats['total_quizzes'] === 2);
    }

    public function test_student_pages_default_to_active_semester_and_can_switch_periods(): void
    {
        $activeQuiz = $this->createQuiz('Kuis Aktif Siswa', $this->activeClassSubject);
        $oldQuiz = $this->createQuiz('Kuis Lama Siswa', $this->oldClassSubject);

        $this->createAttempt($activeQuiz, 88);
        $this->createAttempt($oldQuiz, 64);

        // Dasbor dan jadwal hanya menampilkan kuis periode terpilih.
        $this->actingAs($this->siswa)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->activeSemester->id)
            ->assertSee('Kuis Aktif Siswa')
            ->assertDontSee('Kuis Lama Siswa');

        $this->actingAs($this->siswa)
            ->get(route('siswa.dashboard', ['semester_id' => $this->oldSemester->id]))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->oldSemester->id)
            ->assertSee('Kuis Lama Siswa')
            ->assertDontSee('Kuis Aktif Siswa');

        $this->actingAs($this->siswa)
            ->get(route('siswa.schedule.index'))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->activeSemester->id)
            ->assertSee('Kuis Aktif Siswa')
            ->assertDontSee('Kuis Lama Siswa');

        $this->actingAs($this->siswa)
            ->get(route('siswa.schedule.index', ['semester_id' => $this->oldSemester->id]))
            ->assertOk()
            ->assertSee('Kuis Lama Siswa')
            ->assertDontSee('Kuis Aktif Siswa');

        // Statistik nilai mengikuti semester terpilih, termasuk opsi "semua periode".
        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index'))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $this->activeSemester->id)
            ->assertSee('88,0')
            ->assertDontSee('64,0');

        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index', ['semester_id' => $this->oldSemester->id]))
            ->assertOk()
            ->assertSee('64,0')
            ->assertDontSee('88,0');

        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index', ['semester_id' => '']))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', null)
            ->assertSee('88,0')
            ->assertSee('64,0');
    }

    public function test_top_bar_semester_dropdown_only_appears_on_period_pages_and_keeps_filters(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.quizzes.index', [
                'semester_id' => $this->oldSemester->id,
                'class_id' => $this->class->id,
            ]))
            ->assertOk()
            ->assertSee('id="header-semester"', false)
            ->assertDontSee('Keluar dari akun')
            ->assertSee('sidebar-profile-link', false)
            ->assertSee('Semua periode')
            ->assertSee('value="'.$this->oldSemester->id.'" selected', false)
            ->assertSee('name="class_id" value="'.$this->class->id.'"', false)
            ->assertSee('name="semester_id" value="'.$this->oldSemester->id.'"', false);

        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index', ['semester_id' => '']))
            ->assertOk()
            ->assertSee('id="header-semester"', false)
            ->assertSee('<option value="" selected>Semua periode</option>', false);

        $admin = User::create([
            'name' => 'Admin Semester',
            'username' => 'admin-semester',
            'email' => 'admin-semester@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('id="header-semester"', false)
            ->assertSee('Semester');
    }

    private function createQuiz(string $title, ClassSubject $classSubject): Quiz
    {
        return Quiz::create([
            'teacher_id' => $this->guru->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'class_subject_id' => $classSubject->id,
            'title' => $title,
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc' => 100,
            'weight_essay' => 0,
            'status' => 'published',
            'show_result' => true,
        ]);
    }

    private function attachQuestion(Quiz $quiz, string $text): Question
    {
        return Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => $text,
            'score_weight' => 100,
        ]);
    }

    private function createAttempt(Quiz $quiz, float $score): QuizAttempt
    {
        return QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => $score,
            'essay_score' => 0,
            'final_score' => $score,
        ]);
    }
}
