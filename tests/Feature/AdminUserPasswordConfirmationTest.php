<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserPasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_must_confirm_a_new_password_when_editing_a_user(): void
    {
        $admin = $this->createUser('admin', 'admin');
        $user = $this->createUser('siswa', 'student');

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('Konfirmasi Password Baru');

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), $this->updateData($user, [
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ]))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), $this->updateData($user, [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]))
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_admin_can_edit_user_without_changing_the_password(): void
    {
        $admin = $this->createUser('admin', 'admin');
        $user = $this->createUser('siswa', 'student');

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), $this->updateData($user, [
                'name' => 'Nama diperbarui',
            ]))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('Nama diperbarui', $user->fresh()->name);
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    private function createUser(string $role, string $username): User
    {
        return User::create([
            'name' => ucfirst($username),
            'username' => $username,
            'email' => null,
            'password' => Hash::make('old-password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function updateData(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => true,
            'password' => '',
            'password_confirmation' => '',
        ], $overrides);
    }
}
