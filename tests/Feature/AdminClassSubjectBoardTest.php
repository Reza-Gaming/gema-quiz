<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminClassSubjectBoardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teacher;
    private Semester $semester;
    private Subject $firstSubject;
    private Subject $secondSubject;
    private SchoolClass $firstClass;
    private SchoolClass $secondClass;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Mapel',
            'username' => 'admin-mapel',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->teacher = User::create([
            'name' => 'Guru Pemrograman',
            'username' => 'guru-pemrograman',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->semester = Semester::current();
        $this->firstSubject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);
        $this->secondSubject = Subject::create(['code' => 'BDP', 'name' => 'Basis Data']);
        $this->firstClass = $this->makeClass('X RPL 1');
        $this->secondClass = $this->makeClass('X RPL 2');
    }

    public function test_board_groups_assignments_per_class_and_marks_missing_subjects(): void
    {
        ClassSubject::create([
            'class_id' => $this->firstClass->id,
            'subject_id' => $this->firstSubject->id,
            'teacher_id' => $this->teacher->id,
            'semester_id' => $this->semester->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.class-subjects.index'))
            ->assertOk()
            ->assertSee('Cara pakai halaman ini')
            ->assertSee('Penugasan per kelas')
            ->assertSee('Belum ada guru')
            ->assertSee('Cari kelas, mapel, atau guru')
            ->assertSee('classSubjectBoard(')
            ->assertSee('cs-chip-add')
            ->assertSee('Pemrograman Web')
            ->assertSee('Basis Data')
            ->assertSee('X RPL 1')
            ->assertSee('X RPL 2')
            ->assertViewHas('stats', fn (array $stats) => $stats['total_classes'] === 2
                && $stats['total_assignments'] === 1
                && $stats['covered_subjects'] === 1
                && $stats['classes_without_assignment'] === 1
                && $stats['classes_incomplete'] === 2)
            ->assertViewHas('classOverview', function ($overview) {
                $classes = $overview->keyBy('id');

                return $classes->get($this->firstClass->id)['assignment_count'] === 1
                    && $classes->get($this->firstClass->id)['missing_subject_count'] === 1
                    && $classes->get($this->firstClass->id)['assignments'][0]['teacher_name'] === 'Guru Pemrograman'
                    && $classes->get($this->secondClass->id)['assignment_count'] === 0
                    && count($classes->get($this->secondClass->id)['missing_subjects']) === 2;
            });
    }

    public function test_board_explains_add_search_filter_and_prefill_actions(): void
    {
        $assignment = ClassSubject::create([
            'class_id' => $this->firstClass->id,
            'subject_id' => $this->firstSubject->id,
            'teacher_id' => $this->teacher->id,
            'semester_id' => $this->semester->id,
        ]);

        $this->createQuiz($assignment, 'Kuis Penugasan');

        $this->actingAs($this->admin)
            ->get(route('admin.class-subjects.index'))
            ->assertOk()
            ->assertSee('Tambah mapel ke kelas ini')
            ->assertSee('+ Basis Data')
            ->assertSee('Terkunci')
            ->assertSee('Simpan penugasan')
            ->assertDontSee('data-confirm="Hapus penugasan X RPL 1 — Pemrograman Web', false)
            ->assertSee('prefill(', false)
            ->assertSee('resetFilters()', false)
            ->assertViewHas('classOverview', fn ($overview) => $overview->first()['quiz_count'] === 1
                && $overview->first()['assignments'][0]['quizzes_count'] === 1);
    }

    public function test_admin_can_create_assignment_from_the_form(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.class-subjects.store'), [
                'class_id' => $this->firstClass->id,
                'subject_id' => $this->secondSubject->id,
                'teacher_id' => $this->teacher->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('class_subjects', [
            'class_id' => $this->firstClass->id,
            'subject_id' => $this->secondSubject->id,
            'teacher_id' => $this->teacher->id,
            'semester_id' => $this->semester->id,
        ]);
    }

    public function test_admin_cannot_assign_a_class_from_another_academic_year(): void
    {
        $otherYearClass = SchoolClass::create([
            'name' => 'XI RPL 1',
            'academic_year' => '2025/2026',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.class-subjects.store'), [
                'class_id' => $otherYearClass->id,
                'subject_id' => $this->firstSubject->id,
                'teacher_id' => $this->teacher->id,
            ])
            ->assertSessionHasErrors('class_id');

        $this->assertDatabaseMissing('class_subjects', [
            'class_id' => $otherYearClass->id,
            'subject_id' => $this->firstSubject->id,
        ]);
    }

    public function test_admin_can_delete_assignment_without_quiz_but_not_one_with_quiz(): void
    {
        $invoiceSubject = Subject::create(['code' => 'AK', 'name' => 'Akuntansi']);

        $deletable = ClassSubject::create([
            'class_id' => $this->secondClass->id,
            'subject_id' => $invoiceSubject->id,
            'teacher_id' => $this->teacher->id,
            'semester_id' => $this->semester->id,
        ]);

        $protected = ClassSubject::create([
            'class_id' => $this->firstClass->id,
            'subject_id' => $this->firstSubject->id,
            'teacher_id' => $this->teacher->id,
            'semester_id' => $this->semester->id,
        ]);
        $this->createQuiz($protected, 'Kuis dengan nilai');

        $this->actingAs($this->admin)
            ->delete(route('admin.class-subjects.destroy', $deletable))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('class_subjects', ['id' => $deletable->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.class-subjects.destroy', $protected))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('class_subjects', ['id' => $protected->id]);
    }

    public function test_board_shows_setup_hint_without_active_semester(): void
    {
        Semester::query()->update(['is_active' => false]);

        $this->actingAs($this->admin)
            ->get(route('admin.class-subjects.index'))
            ->assertOk()
            ->assertSee('Belum ada semester aktif')
            ->assertSee('Kelola semester');
    }

    private function makeClass(string $name): SchoolClass
    {
        return SchoolClass::create([
            'name' => $name,
            'academic_year' => $this->semester->academicYear->name,
        ]);
    }

    private function createQuiz(ClassSubject $assignment, string $title): Quiz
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
            'weight_mc' => 100,
            'weight_essay' => 0,
            'status' => 'published',
        ]);
    }
}
