<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminClassStudentAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_list_opens_the_central_student_placement_page_for_that_class(): void
    {
        $admin = $this->createAdmin();
        $semester = Semester::current();
        $class = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => $semester->academicYear->name,
            'academic_year_id' => $semester->academic_year_id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee(route('admin.enrollments.index', ['class_id' => $class->id]), false)
            ->assertSee('Kelola Penempatan');
    }

    public function test_legacy_class_student_url_redirects_to_the_central_placement_page(): void
    {
        $admin = $this->createAdmin();
        $semester = Semester::current();
        $class = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => $semester->academicYear->name,
            'academic_year_id' => $semester->academic_year_id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.classes.students', $class))
            ->assertRedirect(route('admin.enrollments.index', ['class_id' => $class->id]));
    }

    public function test_student_write_actions_are_only_registered_on_the_central_page(): void
    {
        $this->assertTrue(Route::has('admin.enrollments.store'));
        $this->assertTrue(Route::has('admin.enrollments.destroy'));
        $this->assertFalse(Route::has('admin.classes.students.assign'));
        $this->assertFalse(Route::has('admin.classes.students.remove'));
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'username' => 'admin-placement',
            'email' => null,
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
