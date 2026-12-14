<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginBannerController extends Controller
{
    /**
     * Rasio gambar banner yang didukung.
     */
    private const IMAGE_RATIOS = ['16:9', '4:3', '1:1', '4:5', '3:4', '9:16'];

    public function index(): View
    {
        $banners = LoginBanner::orderBy('order')->latest()->paginate(10);
        return view('admin.banners.index', compact('banners'));
    }

    public function create(): View
    {
        return view('admin.banners.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'subtitle'    => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'tag'         => ['nullable', 'string', 'max:100'],
            'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'image_cropped' => ['nullable', 'string', 'max:4194304'],
            'image_ratio' => ['nullable', 'in:' . implode(',', self::IMAGE_RATIOS)],
            'order'       => ['nullable', 'integer'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        $imagePath = null;
        if ($request->filled('image_cropped')) {
            $imagePath = $this->storeCroppedImage((string) $request->input('image_cropped'));
        }
        if (! $imagePath && $request->hasFile('image')) {
            $imagePath = $request->file('image')->store('banners', 'public');
        }

        LoginBanner::create([
            'title'       => $validated['title'],
            'subtitle'    => $validated['subtitle'] ?? null,
            'description' => $validated['description'] ?? null,
            'tag'         => $validated['tag'] ?? 'Belajar Tanpa Batas',
            'image_path'  => $imagePath,
            'image_ratio' => $validated['image_ratio'] ?? '16:9',
            'order'       => $validated['order'] ?? 0,
            'is_active'   => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.banners.index')->with('success', 'Banner login berhasil ditambahkan.');
    }

    public function edit(LoginBanner $banner): View
    {
        return view('admin.banners.edit', compact('banner'));
    }

    public function update(Request $request, LoginBanner $banner): RedirectResponse
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'subtitle'    => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'tag'         => ['nullable', 'string', 'max:100'],
            'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'image_cropped' => ['nullable', 'string', 'max:4194304'],
            'image_ratio' => ['nullable', 'in:' . implode(',', self::IMAGE_RATIOS)],
            'order'       => ['nullable', 'integer'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        $newImagePath = null;

        if ($request->filled('image_cropped')) {
            $newImagePath = $this->storeCroppedImage((string) $request->input('image_cropped'));
        }

        if (! $newImagePath && $request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('banners', 'public');
        }

        if ($newImagePath) {
            if ($banner->image_path && Storage::disk('public')->exists($banner->image_path)) {
                Storage::disk('public')->delete($banner->image_path);
            }
            $banner->image_path = $newImagePath;
        }

        $banner->title       = $validated['title'];
        $banner->subtitle    = $validated['subtitle'] ?? null;
        $banner->description = $validated['description'] ?? null;
        $banner->tag         = $validated['tag'] ?? 'Belajar Tanpa Batas';
        $banner->image_ratio = $validated['image_ratio'] ?? $banner->image_ratio ?? '16:9';
        $banner->order       = $validated['order'] ?? 0;
        $banner->is_active   = $request->boolean('is_active');
        $banner->save();

        return redirect()->route('admin.banners.index')->with('success', 'Banner login berhasil diperbarui.');
    }

    public function destroy(LoginBanner $banner): RedirectResponse
    {
        if ($banner->image_path && Storage::disk('public')->exists($banner->image_path)) {
            Storage::disk('public')->delete($banner->image_path);
        }
        $banner->delete();

        return redirect()->route('admin.banners.index')->with('success', 'Banner login berhasil dihapus.');
    }

    /**
     * Simpan gambar hasil crop (data URL base64) ke disk public.
     */
    private function storeCroppedImage(string $dataUrl): ?string
    {
        if (! preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/s', $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);

        if ($binary === false || $binary === '' || @getimagesizefromstring($binary) === false) {
            return null;
        }

        $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $path = 'banners/' . Str::random(40) . '.' . $extension;

        return Storage::disk('public')->put($path, $binary) ? $path : null;
    }
}
