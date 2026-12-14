<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('account.edit', ['user' => request()->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($user->isSiswa()) {
            $validated = array_merge($validated, $request->validate([
                'nis' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/', Rule::unique('users', 'nis')->ignore($user->id)],
                'nism' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/', Rule::unique('users', 'nism')->ignore($user->id)],
            ]));
        }

        if ($user->isGuru()) {
            $validated = array_merge($validated, $request->validate([
                'kkm' => ['nullable', 'integer', 'min:1', 'max:100'],
            ]));
        }

        if ($request->hasFile('avatar')) {
            $disk = Storage::disk('local');
            $directory = 'avatars/'.$user->id;
            $extension = $request->file('avatar')->extension();
            $newAvatar = $request->file('avatar')->storeAs($directory, 'avatar.'.$extension, 'local');

            if ($newAvatar === false) {
                return back()->withInput()->withErrors([
                    'avatar' => 'Foto profil gagal disimpan. Silakan coba lagi.',
                ]);
            }

            foreach ($disk->files($directory) as $file) {
                if ($file !== $newAvatar) {
                    $disk->delete($file);
                }
            }
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'] ?? null;

        if ($user->isSiswa()) {
            if (array_key_exists('nis', $validated)) {
                $user->nis = $validated['nis'];
            }

            if (array_key_exists('nism', $validated)) {
                $user->nism = $validated['nism'];
            }
        }

        if ($user->isGuru()) {
            $user->kkm = $validated['kkm'] ?? 75;
        }

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        return redirect()->route('account.edit')->with('success', 'Pengaturan akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.min'                     => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed'               => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = $request->user();
        $user->password = $validated['password'];
        $user->save();

        return redirect()->route('account.edit')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function avatar(Request $request): Response
    {
        $disk = Storage::disk('local');
        $directory = 'avatars/'.$request->user()->id;
        $avatar = collect($disk->files($directory))
            ->first(fn (string $file) => str_starts_with(basename($file), 'avatar.'));

        if ($avatar === null) {
            $initials = collect(preg_split('/\s+/', trim($request->user()->name)) ?: [])
                ->filter()
                ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->take(2)
                ->implode('');
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96">'
                .'<rect width="96" height="96" rx="48" fill="#e5f1e7"/>'
                .'<text x="50%" y="50%" dominant-baseline="central" text-anchor="middle" '
                .'font-family="Arial,sans-serif" font-size="32" font-weight="700" fill="#17664e">'
                .e($initials).'</text></svg>';

            return response($svg)->header('Content-Type', 'image/svg+xml')
                ->header('Cache-Control', 'private, no-store');
        }

        return response()->file($disk->path($avatar), [
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
