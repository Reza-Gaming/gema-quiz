<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSupportContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_control_support_card_for_guru_and_siswa_but_never_sees_it(): void
    {
        $admin = $this->createUser('admin', 'admin');
        $teacher = $this->createUser('guru', 'guru');
        $student = $this->createUser('siswa', 'siswa');

        $this->actingAs($admin)
            ->put(route('admin.settings.contact.update'), [
                'contact_url' => 'mailto:admin@gemabangsa.sch.id?subject=Bantuan%20GemaQuiz',
                'support_contact_guru_visible' => 0,
                'support_contact_siswa_visible' => 1,
            ])
            ->assertRedirect(route('admin.settings.contact.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('site_settings', [
            'setting_key' => 'support_contact_card_visible_guru',
            'value' => '0',
        ]);
        $this->assertDatabaseHas('site_settings', [
            'setting_key' => 'support_contact_card_visible_siswa',
            'value' => '1',
        ]);

        $this->actingAs($teacher)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertDontSee('Butuh bantuan?')
            ->assertDontSee('Hubungi admin ↗');

        $this->actingAs($student)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Butuh bantuan?')
            ->assertSee('Hubungi admin ↗');

        $this->actingAs($admin)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertDontSee('Butuh bantuan?')
            ->assertDontSee('Hubungi admin ↗');

        $this->actingAs($admin)
            ->put(route('admin.settings.contact.update'), [
                'contact_url' => 'mailto:admin@gemabangsa.sch.id?subject=Bantuan%20GemaQuiz',
                'support_contact_guru_visible' => 1,
                'support_contact_siswa_visible' => 0,
            ])
            ->assertRedirect(route('admin.settings.contact.edit'));

        $this->actingAs($teacher)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Butuh bantuan?')
            ->assertSee('Hubungi admin ↗');

        $this->actingAs($student)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertDontSee('Butuh bantuan?')
            ->assertDontSee('Hubungi admin ↗');

        $this->actingAs($admin)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertDontSee('Butuh bantuan?')
            ->assertDontSee('Hubungi admin ↗');

        $this->actingAs($admin)
            ->get(route('admin.settings.contact.edit'))
            ->assertOk()
            ->assertSee('Card Hubungi admin — Guru')
            ->assertSee('Card Hubungi admin — Siswa');
    }

    public function test_legacy_visibility_setting_is_used_until_role_specific_settings_are_saved(): void
    {
        $teacher = $this->createUser('guru', 'guru');
        $student = $this->createUser('siswa', 'siswa');

        \App\Models\SiteSetting::create([
            'setting_key' => \App\Models\SiteSetting::SUPPORT_CONTACT_VISIBILITY_KEY,
            'value' => '0',
        ]);

        foreach ([$teacher, $student] as $user) {
            $this->actingAs($user)
                ->get(route('account.edit'))
                ->assertOk()
                ->assertDontSee('Butuh bantuan?');
        }

        \App\Models\SiteSetting::create([
            'setting_key' => \App\Models\SiteSetting::SUPPORT_CONTACT_GURU_VISIBILITY_KEY,
            'value' => '1',
        ]);

        $this->actingAs($teacher)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Butuh bantuan?');

        $this->actingAs($student)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertDontSee('Butuh bantuan?');
    }

    public function test_admin_can_update_contact_link_used_by_navigation_and_login(): void
    {
        $admin = $this->createUser('admin', 'admin');
        $contactUrl = 'https://wa.me/6281234567890';

        $this->actingAs($admin)
            ->get(route('admin.settings.contact.edit'))
            ->assertOk()
            ->assertSee('mailto:admin@gemabangsa.sch.id?subject=Bantuan%20GemaQuiz');

        $this->actingAs($admin)
            ->put(route('admin.settings.contact.update'), ['contact_url' => $contactUrl])
            ->assertRedirect(route('admin.settings.contact.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('site_settings', [
            'setting_key' => 'support_contact_url',
            'value' => $contactUrl,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.contact.edit'))
            ->assertOk()
            ->assertDontSee('Butuh bantuan?')
            ->assertDontSee('Hubungi admin ↗')
            ->assertSee('value="' . $contactUrl . '"', false);

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('href="' . $contactUrl . '"', false)
            ->assertSee('target="_blank" rel="noopener noreferrer"', false);
    }

    public function test_admin_contact_link_rejects_unsafe_schemes(): void
    {
        $admin = $this->createUser('admin', 'admin');

        $this->actingAs($admin)
            ->put(route('admin.settings.contact.update'), ['contact_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('contact_url');

        $this->assertDatabaseMissing('site_settings', [
            'setting_key' => 'support_contact_url',
        ]);
    }

    public function test_admin_contact_link_accepts_email_and_telephone_links(): void
    {
        $admin = $this->createUser('admin', 'admin');

        foreach (['mailto:help@example.com?subject=Bantuan', 'tel:+6281234567890'] as $contactUrl) {
            $this->actingAs($admin)
                ->put(route('admin.settings.contact.update'), ['contact_url' => $contactUrl])
                ->assertRedirect(route('admin.settings.contact.edit'))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('site_settings', [
                'setting_key' => 'support_contact_url',
                'value' => $contactUrl,
            ]);
        }
    }

    public function test_non_admin_cannot_manage_support_contact_link(): void
    {
        $teacher = $this->createUser('guru', 'guru');

        $this->actingAs($teacher)
            ->get(route('admin.settings.contact.edit'))
            ->assertForbidden();
    }

    private function createUser(string $role, string $username): User
    {
        return User::create([
            'name' => ucfirst($username),
            'username' => $username,
            'email' => null,
            'password' => Hash::make('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
