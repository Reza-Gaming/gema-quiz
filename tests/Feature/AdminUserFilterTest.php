<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicYear $currentYear;

    private Semester $oddSemester;

    private Semester $evenSemester;

    private SchoolClass $class;

    private User $activeStudent;

    private User $inactiveStudent;

    private User $previousYearStudent;

    private SchoolClass $previousClass;

    private Semester $previousSemester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createUser('Administrator Filter', 'admin-filter', 'admin');

        $this->currentYear = AcademicYear::firstOrCreate(
            ['name' => '2026/2027'],
            [
                'starts_on' => '2026-07-01',
                'ends_on' => '2027-06-30',
                'is_active' => true,
            ]
        );

        $this->oddSemester = Semester::firstOrCreate(
            ['academic_year_id' => $this->currentYear->id, 'name' => 'Ganjil'],
            [
                'starts_on' => '2026-07-01',
                'ends_on' => '2026-12-31',
                'is_active' => true,
            ]
        );

        $this->evenSemester = Semester::firstOrCreate(
            ['academic_year_id' => $this->currentYear->id, 'name' => 'Genap'],
            [
                'starts_on' => '2027-01-05',
                'ends_on' => '2027-06-30',
                'is_active' => false,
            ]
        );

        $this->class = SchoolClass::create([
            'name' => 'XI RPL 1',
            'academic_year' => '2026/2027',
            'academic_year_id' => $this->currentYear->id,
        ]);

        $this->activeStudent = $this->createUser('Siswa Aktif Filter', 'siswa-aktif-filter', 'siswa');
        $this->inactiveStudent = $this->createUser('Siswa Nonaktif Filter', 'siswa-nonaktif-filter', 'siswa', false);

        ClassEnrollment::create([
            'student_id' => $this->activeStudent->id,
            'class_id' => $this->class->id,
            'semester_id' => $this->evenSemester->id,
        ]);

        ClassEnrollment::create([
            'student_id' => $this->inactiveStudent->id,
            'class_id' => $this->class->id,
            'semester_id' => $this->oddSemester->id,
        ]);

        $previousYear = AcademicYear::firstOrCreate(
            ['name' => '2025/2026'],
            [
                'starts_on' => '2025-07-01',
                'ends_on' => '2026-06-30',
                'is_active' => false,
            ]
        );

        $this->previousSemester = Semester::firstOrCreate(
            ['academic_year_id' => $previousYear->id, 'name' => 'Genap'],
            [
                'starts_on' => '2026-01-05',
                'ends_on' => '2026-06-30',
                'is_active' => false,
            ]
        );

        $this->previousClass = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => '2025/2026',
            'academic_year_id' => $previousYear->id,
        ]);

        $this->previousYearStudent = $this->createUser('Siswa Tahun Lalu', 'siswa-tahun-lalu', 'siswa');

        ClassEnrollment::create([
            'student_id' => $this->previousYearStudent->id,
            'class_id' => $this->previousClass->id,
            'semester_id' => $this->previousSemester->id,
        ]);
    }

    public function test_admin_can_filter_students_by_active_status(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'siswa', 'status' => 'aktif']))
            ->assertOk()
            ->assertSee('Siswa Aktif Filter')
            ->assertDontSee('Siswa Nonaktif Filter')
            ->assertSee('status=aktif', false)
            // Tombol "Semua" harus kembali ke daftar tanpa filter status.
            ->assertSee('href="'.route('admin.users.index', ['role' => 'siswa']).'"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'siswa', 'status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Siswa Nonaktif Filter')
            ->assertDontSee('Siswa Aktif Filter')
            ->assertSee('status=nonaktif', false)
            ->assertSee('href="'.route('admin.users.index', ['role' => 'siswa']).'"', false);
    }

    public function test_admin_can_filter_students_by_semester(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.users.index', [
                'role' => 'siswa',
                'semester_id' => $this->evenSemester->id,
            ]))
            ->assertOk()
            ->assertSee('Siswa Aktif Filter')
            ->assertDontSee('Siswa Nonaktif Filter')
            ->assertDontSee('Siswa Tahun Lalu');
    }

    public function test_admin_can_filter_students_by_academic_year(): void
    {
        $previousYear = $this->previousClass->academicYearRecord;

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', [
                'role' => 'siswa',
                'academic_year_id' => $previousYear->id,
            ]))
            ->assertOk()
            ->assertSee('Siswa Tahun Lalu')
            ->assertDontSee('Siswa Aktif Filter')
            ->assertDontSee('Siswa Nonaktif Filter');
    }

    public function test_admin_can_combine_class_semester_and_status_filters(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.users.index', [
                'role' => 'siswa',
                'class_id' => $this->class->id,
                'semester_id' => $this->evenSemester->id,
                'academic_year_id' => $this->currentYear->id,
                'status' => 'aktif',
            ]));

        $response->assertOk()
            ->assertSee('Siswa Aktif Filter')
            ->assertDontSee('Siswa Nonaktif Filter')
            ->assertDontSee('Siswa Tahun Lalu')
            ->assertSee('class_id='.$this->class->id, false)
            ->assertSee('semester_id='.$this->evenSemester->id, false)
            ->assertSee('academic_year_id='.$this->currentYear->id, false);
    }

    private function createUser(string $name, string $username, string $role, bool $active = true): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'password' => Hash::make('password'),
            'role' => $role,
            'is_active' => $active,
        ]);
    }
}
