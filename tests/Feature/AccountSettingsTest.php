<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_their_account_without_changing_role(): void
    {
        $user = User::create([
            'name' => 'Original Name',
            'username' => 'original-user',
            'email' => 'original@example.test',
            'password' => Hash::make('old-password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Pengaturan akun')
            ->assertSee('Foto profil');

        $this->actingAs($user)
            ->put(route('account.update'), [
                'name' => 'Updated Name',
                'username' => 'attempted-user-change',
                'email' => 'updated@example.test',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'username' => 'original-user',
            'email' => 'updated@example.test',
            'role' => 'guru',
        ]);
    }

    public function test_user_must_confirm_the_current_password_before_changing_it(): void
    {
        $user = User::create([
            'name' => 'Student',
            'username' => 'student',
            'email' => null,
            'password' => Hash::make('old-password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('account.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'email' => null,
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_student_can_update_nis_and_nism_but_not_username(): void
    {
        $student = User::create([
            'name' => 'Siswa',
            'username' => 'student-identity',
            'email' => null,
            'password' => Hash::make('old-password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->actingAs($student)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('NIS')
            ->assertSee('NISM')
            ->assertSee('Username hanya dapat diubah oleh admin.');

        $this->actingAs($student)
            ->put(route('account.update'), [
                'name' => $student->name,
                'username' => 'changed-by-student',
                'email' => null,
                'nis' => '2026001',
                'nism' => '0012345678',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'username' => 'student-identity',
            'nis' => '2026001',
            'nism' => '0012345678',
        ]);
    }

    public function test_student_cannot_use_another_users_nis_or_nism(): void
    {
        $student = User::create([
            'name' => 'Siswa',
            'username' => 'student-unique',
            'password' => Hash::make('old-password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        User::create([
            'name' => 'Siswa Lain',
            'username' => 'other-student',
            'nis' => '2026002',
            'nism' => '0012345679',
            'password' => Hash::make('old-password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->actingAs($student)
            ->put(route('account.update'), [
                'name' => $student->name,
                'email' => null,
                'nis' => '2026002',
                'nism' => '0012345679',
            ])
            ->assertSessionHasErrors(['nis', 'nism']);

        $this->assertNull($student->fresh()->nis);
        $this->assertNull($student->fresh()->nism);
    }

    public function test_student_nis_and_nism_must_contain_digits_only(): void
    {
        $student = User::create([
            'name' => 'Siswa',
            'username' => 'student-digits',
            'password' => Hash::make('old-password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $this->actingAs($student)
            ->put(route('account.update'), [
                'name' => $student->name,
                'email' => null,
                'nis' => '2026A01',
                'nism' => '0012-345678',
            ])
            ->assertSessionHasErrors(['nis', 'nism']);

        $this->assertNull($student->fresh()->nis);
        $this->assertNull($student->fresh()->nism);
    }

    public function test_teacher_can_set_their_own_kkm(): void
    {
        $teacher = User::create([
            'name' => 'Guru KKM',
            'username' => 'guru-kkm',
            'password' => Hash::make('old-password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->assertSame(75, $teacher->kkmValue());

        $this->actingAs($teacher)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('KKM (standar ketuntasan)')
            ->assertSee('Nilai minimum agar siswa dianggap tuntas');

        $this->actingAs($teacher)
            ->put(route('account.update'), [
                'name' => $teacher->name,
                'email' => null,
                'kkm' => 82,
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame(82, $teacher->fresh()->kkmValue());
        $this->assertDatabaseHas('users', ['id' => $teacher->id, 'kkm' => 82]);
    }

    public function test_teacher_kkm_must_be_between_1_and_100(): void
    {
        $teacher = User::create([
            'name' => 'Guru KKM',
            'username' => 'guru-kkm-invalid',
            'password' => Hash::make('old-password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->put(route('account.update'), [
                'name' => $teacher->name,
                'email' => null,
                'kkm' => 0,
            ])
            ->assertSessionHasErrors('kkm');

        $this->actingAs($teacher)
            ->put(route('account.update'), [
                'name' => $teacher->name,
                'email' => null,
                'kkm' => 101,
            ])
            ->assertSessionHasErrors('kkm');

        $this->assertSame(75, $teacher->fresh()->kkmValue());
    }

    public function test_student_cannot_change_their_kkm(): void
    {
        $student = User::create([
            'name' => 'Siswa KKM',
            'username' => 'siswa-kkm',
            'password' => Hash::make('old-password'),
            'role' => 'siswa',
            'is_active' => true,
            'kkm' => 75,
        ]);

        $this->actingAs($student)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertDontSee('KKM (standar ketuntasan)');

        $this->actingAs($student)
            ->put(route('account.update'), [
                'name' => $student->name,
                'email' => null,
                'kkm' => 40,
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame(75, $student->fresh()->kkmValue());
    }

    public function test_account_settings_require_authentication(): void
    {
        $this->get(route('account.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_profile_photo_is_saved_outside_the_database_and_served_to_its_owner(): void
    {
        Storage::fake('local');

        $user = User::create([
            'name' => 'Teacher',
            'username' => 'teacher',
            'email' => null,
            'password' => Hash::make('old-password'),
            'role' => 'guru',
            'is_active' => true,
        ]);
        $this->actingAs($user)
            ->get(route('account.avatar'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $image = UploadedFile::fake()->createWithContent(
            'avatar.png',
            file_get_contents(public_path('images/logo.png'))
        );

        $this->actingAs($user)
            ->put(route('account.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'email' => null,
                'avatar' => $image,
            ])
            ->assertRedirect(route('account.edit'));

        Storage::disk('local')->assertExists('avatars/'.$user->id.'/avatar.png');

        $this->actingAs($user)
            ->get(route('account.avatar'))
            ->assertOk();
    }
}
