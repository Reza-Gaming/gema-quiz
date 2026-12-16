<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Administrator',
            'username' => 'admin-csv',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_import_semicolon_delimited_csv_with_header(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'tes import akun.csv',
            "nama;username;nis;nism;email;kelas\r\n"
            ."Dendi Maulana;dendigaming;23050890;23050895038;dendirajahacker@gmail.com;XI RPL 1\r\n"
        );

        $this->actingAs($this->admin)
            ->post(route('admin.users.import'), ['file' => $file])
            ->assertRedirect(route('admin.users.index', ['role' => 'siswa']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Dendi Maulana',
            'username' => 'dendigaming',
            'nis' => '23050890',
            'nism' => '23050895038',
            'email' => 'dendirajahacker@gmail.com',
            'role' => 'siswa',
        ]);

        $this->assertDatabaseMissing('users', ['name' => 'nama;username;nis;nism;email;kelas']);
        $this->assertDatabaseCount('users', 2);

        $dendi = User::where('username', 'dendigaming')->firstOrFail();
        $this->assertTrue(Hash::check('23050890', $dendi->password));
    }

    public function test_semicolon_delimited_csv_without_header_imports_first_row(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'siswa.csv',
            "Budi Santoso;budi.s;12345;67890;budi@example.test\r\n"
        );

        $this->actingAs($this->admin)
            ->post(route('admin.users.import'), ['file' => $file])
            ->assertRedirect(route('admin.users.index', ['role' => 'siswa']));

        $this->assertDatabaseHas('users', [
            'name' => 'Budi Santoso',
            'username' => 'budi.s',
            'nis' => '12345',
            'nism' => '67890',
            'email' => 'budi@example.test',
        ]);
    }
}
