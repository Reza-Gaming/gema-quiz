<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\ClassEnrollmentChange;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminClassPromotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_promote_selected_students_and_create_the_mapped_target_class(): void
    {
        $admin = $this->createUser('admin', 'admin-promote');
        [$sourceSemester, $targetSemester, $sourceClass] = $this->makePromotionPeriodsAndClass();
        $firstStudent = $this->createUser('siswa', 'promote-one', 'Siswa Naik Satu');
        $secondStudent = $this->createUser('siswa', 'promote-two', 'Siswa Naik Dua');
        $excludedStudent = $this->createUser('siswa', 'promote-repeat', 'Siswa Tinggal Kelas');

        foreach ([$firstStudent, $secondStudent, $excludedStudent] as $student) {
            ClassEnrollment::create([
                'student_id' => $student->id,
                'class_id' => $sourceClass->id,
                'semester_id' => $sourceSemester->id,
            ]);
        }
        $activeSemesterId = Semester::current()->id;

        $this->actingAs($admin)
            ->post(route('admin.promotions.store'), [
                'source_semester_id' => $sourceSemester->id,
                'target_semester_id' => $targetSemester->id,
                'mappings' => [
                    $sourceClass->id => [
                        'target_name' => 'XI RPL 1',
                        'student_ids' => [$firstStudent->id, $secondStudent->id],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.promotions.index', [
                'source_semester_id' => $sourceSemester->id,
                'target_semester_id' => $targetSemester->id,
            ]))
            ->assertSessionHas('success', "2 siswa berhasil ditempatkan pada {$targetSemester->academicYear->name} • {$targetSemester->name}. 1 kelas tujuan baru dibuat.");

        $targetClass = SchoolClass::where('academic_year_id', $targetSemester->academic_year_id)
            ->where('name', 'XI RPL 1')
            ->firstOrFail();

        foreach ([$firstStudent, $secondStudent] as $student) {
            $this->assertDatabaseHas('class_enrollments', [
                'student_id' => $student->id,
                'class_id' => $sourceClass->id,
                'semester_id' => $sourceSemester->id,
            ]);
            $this->assertDatabaseHas('class_enrollments', [
                'student_id' => $student->id,
                'class_id' => $targetClass->id,
                'semester_id' => $targetSemester->id,
            ]);
        }

        $this->assertDatabaseMissing('class_enrollments', [
            'student_id' => $excludedStudent->id,
            'semester_id' => $targetSemester->id,
        ]);
        $this->assertSame(2, ClassEnrollmentChange::where('semester_id', $targetSemester->id)->count());
        $this->assertSame($activeSemesterId, Semester::current()->id);
        $this->assertFalse($targetSemester->fresh()->is_active);
    }

    public function test_promotion_page_preselects_students_and_suggests_the_next_grade_class(): void
    {
        $admin = $this->createUser('admin', 'admin-promote-preview');
        [$sourceSemester, $targetSemester, $sourceClass] = $this->makePromotionPeriodsAndClass();
        $student = $this->createUser('siswa', 'promote-preview', 'Siswa Pratinjau');
        ClassEnrollment::create([
            'student_id' => $student->id,
            'class_id' => $sourceClass->id,
            'semester_id' => $sourceSemester->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.promotions.index', [
                'source_semester_id' => $sourceSemester->id,
                'target_semester_id' => $targetSemester->id,
            ]))
            ->assertOk()
            ->assertSee('XI RPL 1')
            ->assertSee('Siswa Pratinjau')
            ->assertSee('data-selected-student-ids="['.$student->id.']"', false)
            ->assertSee('Proses kenaikan');
    }

    public function test_promotion_rejects_students_already_enrolled_in_the_target_semester(): void
    {
        $admin = $this->createUser('admin', 'admin-promote-conflict');
        [$sourceSemester, $targetSemester, $sourceClass] = $this->makePromotionPeriodsAndClass();
        $student = $this->createUser('siswa', 'promote-conflict', 'Siswa Sudah Terdaftar');
        $existingTargetClass = SchoolClass::create([
            'name' => 'XI RPL 1',
            'academic_year' => $targetSemester->academicYear->name,
            'academic_year_id' => $targetSemester->academic_year_id,
        ]);
        ClassEnrollment::create([
            'student_id' => $student->id,
            'class_id' => $sourceClass->id,
            'semester_id' => $sourceSemester->id,
        ]);
        ClassEnrollment::create([
            'student_id' => $student->id,
            'class_id' => $existingTargetClass->id,
            'semester_id' => $targetSemester->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.promotions.index', [
                'source_semester_id' => $sourceSemester->id,
                'target_semester_id' => $targetSemester->id,
            ]))
            ->assertOk()
            ->assertSee('Sudah ditempatkan di XI RPL 1')
            ->assertSee('data-selected-student-ids="[]"', false);

        $this->actingAs($admin)
            ->from(route('admin.promotions.index'))
            ->post(route('admin.promotions.store'), [
                'source_semester_id' => $sourceSemester->id,
                'target_semester_id' => $targetSemester->id,
                'mappings' => [
                    $sourceClass->id => [
                        'target_name' => 'XI RPL 1',
                        'student_ids' => [$student->id],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.promotions.index'))
            ->assertSessionHasErrors('mappings');

        $this->assertSame(0, ClassEnrollmentChange::where('semester_id', $targetSemester->id)->count());
        $this->assertSame(2, ClassEnrollment::where('student_id', $student->id)->count());
    }

    private function makePromotionPeriodsAndClass(): array
    {
        $sourceYear = AcademicYear::current();
        $sourceSemester = Semester::where('academic_year_id', $sourceYear->id)
            ->where('name', 'Genap')
            ->firstOrFail();
        $targetYear = AcademicYear::create([
            'name' => '2027/2028',
            'starts_on' => '2027-07-01',
            'ends_on' => '2028-06-30',
            'is_active' => false,
        ]);
        $targetSemester = Semester::create([
            'academic_year_id' => $targetYear->id,
            'name' => 'Ganjil',
            'starts_on' => '2027-07-01',
            'ends_on' => '2027-12-31',
            'is_active' => false,
        ]);
        $sourceClass = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => $sourceYear->name,
            'academic_year_id' => $sourceYear->id,
        ]);

        return [$sourceSemester, $targetSemester, $sourceClass];
    }

    private function createUser(string $role, string $username, string $name = 'Pengguna'): User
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
