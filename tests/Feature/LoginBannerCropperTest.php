<?php

namespace Tests\Feature;

use App\Models\LoginBanner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoginBannerCropperTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::create([
            'name'      => 'Admin Sekolah',
            'username'  => 'admin-banner',
            'email'     => 'admin-banner@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_store_cropped_banner_image(): void
    {
        $binary = base64_decode($this->tinyPng());

        $this->actingAs($this->admin)
            ->post(route('admin.banners.store'), [
                'title'         => 'Banner Hasil Crop',
                'tag'           => 'Belajar',
                'image_cropped' => 'data:image/png;base64,' . $this->tinyPng(),
                'order'         => 1,
                'is_active'     => 1,
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner = LoginBanner::firstOrFail();

        $this->assertNotNull($banner->image_path);
        Storage::disk('public')->assertExists($banner->image_path);
        $this->assertSame($binary, Storage::disk('public')->get($banner->image_path));
    }

    public function test_admin_can_replace_existing_banner_image_with_crop(): void
    {
        Storage::disk('public')->put('banners/old-banner.png', 'old-image');

        $banner = LoginBanner::create([
            'title'      => 'Banner Lama',
            'order'      => 1,
            'is_active'  => true,
            'image_path' => 'banners/old-banner.png',
        ]);

        $binary = base64_decode($this->tinyPng());

        $this->actingAs($this->admin)
            ->put(route('admin.banners.update', $banner), [
                'title'         => 'Banner Baru',
                'tag'           => 'Belajar',
                'image_cropped' => 'data:image/png;base64,' . $this->tinyPng(),
                'order'         => 1,
                'is_active'     => 1,
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner->refresh();

        Storage::disk('public')->assertMissing('banners/old-banner.png');
        Storage::disk('public')->assertExists($banner->image_path);
        $this->assertSame($binary, Storage::disk('public')->get($banner->image_path));
    }

    public function test_admin_can_choose_portrait_ratio_for_banner(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.banners.store'), [
                'title'         => 'Banner Potret',
                'tag'           => 'Belajar',
                'image_cropped' => 'data:image/png;base64,' . $this->tinyPng(),
                'image_ratio'   => '9:16',
                'order'         => 1,
                'is_active'     => 1,
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner = LoginBanner::firstOrFail();

        $this->assertSame('9:16', $banner->image_ratio);

        Auth::logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Banner Potret')
            ->assertSee('aspect-[9/16]', false)
            ->assertSee('h-[520px]', false);
    }

    public function test_admin_can_store_all_supported_ratios(): void
    {
        foreach (['16:9', '4:3', '1:1', '4:5', '3:4', '9:16'] as $index => $ratio) {
            $this->actingAs($this->admin)
                ->post(route('admin.banners.store'), [
                    'title'         => 'Banner ' . $ratio,
                    'tag'           => 'Belajar',
                    'image_cropped' => 'data:image/png;base64,' . $this->tinyPng(),
                    'image_ratio'   => $ratio,
                    'order'         => $index,
                    'is_active'     => 1,
                ])
                ->assertRedirect(route('admin.banners.index'))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(6, LoginBanner::count());
    }

    public function test_login_banner_image_uses_fixed_ratio_frame(): void
    {
        Storage::disk('public')->put('banners/login-banner.png', base64_decode($this->tinyPng()));

        LoginBanner::create([
            'title'      => 'Banner Login',
            'order'      => 1,
            'is_active'  => true,
            'image_path' => 'banners/login-banner.png',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Banner Login')
            ->assertSee('aspect-video', false)
            ->assertSee('w-[640px]', false)
            ->assertSee('object-cover', false);
    }

    public function test_edit_page_renders_cropper_controls(): void
    {
        Storage::disk('public')->put('banners/edit-banner.png', base64_decode($this->tinyPng()));

        $banner = LoginBanner::create([
            'title'      => 'Banner Edit',
            'order'      => 1,
            'is_active'  => true,
            'image_path' => 'banners/edit-banner.png',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.banners.edit', $banner))
            ->assertOk()
            ->assertSee('image_cropped', false)
            ->assertSee('/build/assets/app-', false)
            ->assertDontSee('cdn.jsdelivr.net', false)
            ->assertSee('bannerCropper', false)
            ->assertSee('16:9 Lanskap')
            ->assertSee('4:3 Lanskap')
            ->assertSee('1:1 Persegi')
            ->assertSee('4:5 Potret')
            ->assertSee('3:4 Potret')
            ->assertSee('9:16 Potret');
    }

    private function tinyPng(): string
    {
        return 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    }
}
