<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementModalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Administrator',
            'username' => 'admin-modal',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->student = User::create([
            'name' => 'Siswa Modal',
            'username' => 'siswa-modal',
            'email' => 'siswa-modal@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
    }

    public function test_admin_users_page_renders_edit_popup_and_crud_actions(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Tambah Pengguna')
            ->assertSee('Hapus pengguna '.$this->student->name.'?')
            ->assertSee('data-edit-user="'.$this->student->id.'"', false)
            ->assertSee('id="edit-user-modal-'.$this->student->id.'"', false)
            ->assertSee('action="'.route('admin.users.update', $this->student).'"', false)
            ->assertSee('name="edit_user_id" value="'.$this->student->id.'"', false)
            ->assertDontSee('href="'.route('admin.users.edit', $this->student).'"', false);
    }

    public function test_admin_can_update_user_from_popup_form(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->student), [
                'edit_user_id' => $this->student->id,
                'name' => 'Siswa Diperbarui',
                'username' => 'siswa-diperbarui',
                'email' => 'siswa-diperbarui@gemabangsa.sch.id',
                'role' => 'siswa',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $this->student->id,
            'name' => 'Siswa Diperbarui',
            'username' => 'siswa-diperbarui',
            'email' => 'siswa-diperbarui@gemabangsa.sch.id',
            'role' => 'siswa',
            'is_active' => true,
        ]);
    }

    public function test_invalid_popup_update_reopens_the_same_edit_modal(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.users.index'))
            ->put(route('admin.users.update', $this->student), [
                'edit_user_id' => $this->student->id,
                'name' => $this->student->name,
                'username' => $this->student->username,
                'email' => 'bukan-email',
                'role' => 'siswa',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('email');

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('id="edit-user-modal-'.$this->student->id.'"', false)
            ->assertSee('data-auto-open="true"', false)
            ->assertSee('bukan-email');
    }
}
