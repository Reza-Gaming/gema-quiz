<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\SchoolClass;
use App\Models\StudentClass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserIdentityFieldTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Identitas',
            'username' => 'admin-identitas',
            'email' => 'admin-identitas@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_store_user_with_separate_username_nis_and_nism(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Siswa Baru',
                'username' => 'siswa-baru',
                'nis' => '2026001',
                'nism' => '0012345678',
                'email' => 'siswa-baru@example.test',
                'password' => 'password',
                'role' => 'siswa',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'siswa-baru',
            'nis' => '2026001',
            'nism' => '0012345678',
        ]);
    }

    public function test_user_identity_fields_must_be_unique(): void
    {
        $existing = User::create([
            'name' => 'Siswa Lama',
            'username' => 'siswa-lama',
            'nis' => '2026001',
            'nism' => '0012345678',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Siswa Duplikat',
                'username' => 'siswa-duplikat',
                'nis' => $existing->nis,
                'nism' => $existing->nism,
                'password' => 'password',
                'role' => 'siswa',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['nis', 'nism']);
    }

    public function test_admin_user_nis_and_nism_must_contain_digits_only(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Siswa Tidak Valid',
                'username' => 'siswa-tidak-valid',
                'nis' => '2026A01',
                'nism' => '0012-345678',
                'password' => 'password',
                'role' => 'siswa',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['nis', 'nism']);

        $student = User::create([
            'name' => 'Siswa Edit',
            'username' => 'siswa-edit',
            'nis' => '2026003',
            'nism' => '0012345680',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $student), [
                'name' => $student->name,
                'username' => $student->username,
                'nis' => 'ABC',
                'nism' => '123 456',
                'password' => '',
                'password_confirmation' => '',
                'role' => 'siswa',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['nis', 'nism']);

        $this->assertSame('2026003', $student->fresh()->nis);
        $this->assertSame('0012345680', $student->fresh()->nism);
    }

    public function test_user_can_login_with_username_only(): void
    {
        $student = User::create([
            'name' => 'Siswa Login',
            'username' => 'siswa-login',
            'nis' => '2026002',
            'nism' => '0012345679',
            'email' => 'siswa-login@example.test',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Username')
            ->assertDontSee('Username / NIS / NISM / Email');

        $this->post(route('login'), [
            'login' => 'siswa-login',
            'password' => 'password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('siswa.dashboard'));

        $this->assertAuthenticatedAs($student);

        foreach (['2026002', '0012345679', 'siswa-login@example.test'] as $identifier) {
            Auth::logout();
            $this->flushSession();

            $this->post(route('login'), [
                'login' => $identifier,
                'password' => 'password',
            ])->assertSessionHasErrors('login');

            $this->assertGuest();
        }
    }

    public function test_admin_user_search_matches_nis_and_nism(): void
    {
        User::create([
            'name' => 'Siswa Dicari',
            'username' => 'siswa-dicari',
            'nis' => '7777001',
            'nism' => '8888001',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['search' => '7777001']))
            ->assertOk()
            ->assertSee('Siswa Dicari');

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['search' => '8888001']))
            ->assertOk()
            ->assertSee('Siswa Dicari');
    }

    public function test_admin_can_filter_students_by_class(): void
    {
        $firstClass = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => '2026/2027',
        ]);
        $secondClass = SchoolClass::create([
            'name' => 'X TKJ 1',
            'academic_year' => '2026/2027',
        ]);

        $firstStudent = User::create([
            'name' => 'Siswa Kelas RPL',
            'username' => 'siswa-kelas-rpl',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $secondStudent = User::create([
            'name' => 'Siswa Kelas TKJ',
            'username' => 'siswa-kelas-tkj',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $unassignedStudent = User::create([
            'name' => 'Siswa Belum Berkelas',
            'username' => 'siswa-tanpa-kelas',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        StudentClass::create(['student_id' => $firstStudent->id, 'class_id' => $firstClass->id]);
        StudentClass::create(['student_id' => $secondStudent->id, 'class_id' => $secondClass->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', [
                'role' => 'siswa',
                'class_id' => $firstClass->id,
            ]))
            ->assertOk()
            ->assertSee('Filter kelas')
            ->assertSee('Siswa Kelas RPL')
            ->assertDontSee('Siswa Kelas TKJ')
            ->assertDontSee('Siswa Belum Berkelas')
            ->assertSee('class_id=' . $firstClass->id, false);
    }
}
