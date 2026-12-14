<?php

namespace Tests\Feature;

use App\Models\ClassEnrollment;
use App\Models\ClassEnrollmentChange;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\StudentClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminClassEnrollmentBulkAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_place_and_move_multiple_students_in_one_request(): void
    {
        $admin = $this->createUser('admin', 'admin-bulk');
        $semester = Semester::current();
        $year = $semester->academicYear;
        $targetClass = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => $year->name,
            'academic_year_id' => $year->id,
        ]);
        $previousClass = SchoolClass::create([
            'name' => 'X RPL 2',
            'academic_year' => $year->name,
            'academic_year_id' => $year->id,
        ]);
        $newStudent = $this->createUser('siswa', 'siswa-baru', 'Siswa Baru');
        $movingStudent = $this->createUser('siswa', 'siswa-pindah', 'Siswa Pindah');
        $alreadyInClassStudent = $this->createUser('siswa', 'siswa-tetap', 'Siswa Tetap');
        $otherSemester = Semester::where('academic_year_id', $year->id)
            ->whereKeyNot($semester->id)
            ->firstOrFail();

        ClassEnrollment::create([
            'student_id' => $movingStudent->id,
            'class_id' => $previousClass->id,
            'semester_id' => $semester->id,
        ]);
        ClassEnrollment::create([
            'student_id' => $movingStudent->id,
            'class_id' => $previousClass->id,
            'semester_id' => $otherSemester->id,
        ]);
        StudentClass::create([
            'student_id' => $movingStudent->id,
            'class_id' => $previousClass->id,
        ]);
        ClassEnrollment::create([
            'student_id' => $alreadyInClassStudent->id,
            'class_id' => $targetClass->id,
            'semester_id' => $semester->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.enrollments.store'), [
                'student_ids' => [$newStudent->id, $movingStudent->id, $alreadyInClassStudent->id],
                'class_id' => $targetClass->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', '2 siswa berhasil ditempatkan atau dipindahkan. 1 siswa lainnya sudah terdaftar di kelas tujuan.');

        $this->assertDatabaseHas('class_enrollments', [
            'student_id' => $newStudent->id,
            'class_id' => $targetClass->id,
            'semester_id' => $semester->id,
        ]);
        $this->assertDatabaseHas('class_enrollments', [
            'student_id' => $movingStudent->id,
            'class_id' => $targetClass->id,
            'semester_id' => $semester->id,
        ]);
        $this->assertDatabaseMissing('class_enrollments', [
            'student_id' => $movingStudent->id,
            'class_id' => $previousClass->id,
            'semester_id' => $semester->id,
        ]);
        $this->assertDatabaseHas('class_enrollments', [
            'student_id' => $movingStudent->id,
            'class_id' => $previousClass->id,
            'semester_id' => $otherSemester->id,
        ]);
        $this->assertDatabaseHas('student_classes', [
            'student_id' => $movingStudent->id,
            'class_id' => $targetClass->id,
        ]);
        $this->assertDatabaseMissing('student_classes', [
            'student_id' => $movingStudent->id,
            'class_id' => $previousClass->id,
        ]);
        $this->assertSame(2, ClassEnrollmentChange::where('semester_id', $semester->id)->count());
    }

    public function test_admin_enrollment_page_offers_bulk_student_selection_and_search(): void
    {
        $admin = $this->createUser('admin', 'admin-bulk');
        $this->createUser('siswa', 'siswa-cari', 'Siswa untuk Dicari');
        $semester = Semester::current();
        $class = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => $semester->academicYear->name,
            'academic_year_id' => $semester->academic_year_id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.enrollments.index', ['class_id' => $class->id]))
            ->assertOk()
            ->assertSee('Pilih hasil')
            ->assertSee('Hapus pilihan')
            ->assertSee('Cari nama, NIS, atau username')
            ->assertSee('Filter kelas saat ini')
            ->assertSee('Filter kelas penempatan')
            ->assertSee('Belum ditempatkan')
            ->assertSee('data-has-classes="true"', false)
            ->assertSee('data-class-filter="'.$class->id.'"', false)
            ->assertSee('value="'.$class->id.'" selected', false)
            ->assertSee('name="student_ids[]"', false);
    }

    public function test_admin_can_remove_a_student_and_record_the_enrollment_change(): void
    {
        $admin = $this->createUser('admin', 'admin-remove');
        $semester = Semester::current();
        $class = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => $semester->academicYear->name,
            'academic_year_id' => $semester->academic_year_id,
        ]);
        $student = $this->createUser('siswa', 'siswa-remove', 'Siswa Dikeluarkan');
        $enrollment = ClassEnrollment::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'semester_id' => $semester->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.enrollments.destroy', $enrollment))
            ->assertRedirect()
            ->assertSessionHas('success', 'Penempatan siswa pada semester aktif berhasil dihapus.');

        $this->assertDatabaseMissing('class_enrollments', ['id' => $enrollment->id]);
        $this->assertDatabaseHas('class_enrollment_changes', [
            'student_id' => $student->id,
            'semester_id' => $semester->id,
            'from_class_id' => $class->id,
            'to_class_id' => null,
            'changed_by' => $admin->id,
        ]);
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
