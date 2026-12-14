<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function edit(): View
    {
        $contactUrl = SiteSetting::supportContactUrl();
        $supportContactGuruVisible = SiteSetting::supportContactCardVisibleForRole('guru');
        $supportContactSiswaVisible = SiteSetting::supportContactCardVisibleForRole('siswa');

        return view('admin.settings.contact', compact(
            'contactUrl',
            'supportContactGuruVisible',
            'supportContactSiswaVisible',
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'contact_url' => [
                'required',
                'string',
                'max:2048',
                function ($attribute, $value, $fail) {
                    if (! $this->isValidContactUrl($value)) {
                        $fail('Masukkan tautan HTTP/HTTPS, alamat email mailto:, atau nomor telepon tel: yang valid.');
                    }
                },
            ],
            'support_contact_guru_visible' => ['sometimes', 'boolean'],
            'support_contact_siswa_visible' => ['sometimes', 'boolean'],
        ]);

        SiteSetting::query()->updateOrCreate(
            ['setting_key' => SiteSetting::SUPPORT_CONTACT_KEY],
            ['value' => $validated['contact_url']]
        );

        if (array_key_exists('support_contact_guru_visible', $validated)) {
            SiteSetting::query()->updateOrCreate(
                ['setting_key' => SiteSetting::SUPPORT_CONTACT_GURU_VISIBILITY_KEY],
                ['value' => $validated['support_contact_guru_visible'] ? '1' : '0']
            );
        }

        if (array_key_exists('support_contact_siswa_visible', $validated)) {
            SiteSetting::query()->updateOrCreate(
                ['setting_key' => SiteSetting::SUPPORT_CONTACT_SISWA_VISIBILITY_KEY],
                ['value' => $validated['support_contact_siswa_visible'] ? '1' : '0']
            );
        }

        return redirect()
            ->route('admin.settings.contact.edit')
            ->with('success', 'Pengaturan Hubungi admin berhasil diperbarui.');
    }

    private function isValidContactUrl(string $value): bool
    {
        $parts = parse_url($value);

        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (in_array($scheme, ['http', 'https'], true)) {
            return filter_var($value, FILTER_VALIDATE_URL) !== false
                && ! empty($parts['host']);
        }

        if ($scheme === 'mailto') {
            $email = rawurldecode(explode('?', substr($value, 7), 2)[0]);

            return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        }

        if ($scheme === 'tel') {
            return preg_match('/^\+?[0-9().\-\s]{5,30}$/', substr($value, 4)) === 1;
        }

        return false;
    }
}
