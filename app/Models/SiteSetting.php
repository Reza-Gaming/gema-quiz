<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    public const SUPPORT_CONTACT_KEY = 'support_contact_url';

    public const SUPPORT_CONTACT_VISIBILITY_KEY = 'support_contact_card_visible';

    public const SUPPORT_CONTACT_GURU_VISIBILITY_KEY = 'support_contact_card_visible_guru';

    public const SUPPORT_CONTACT_SISWA_VISIBILITY_KEY = 'support_contact_card_visible_siswa';

    public const DEFAULT_SUPPORT_CONTACT_URL = 'mailto:admin@gemabangsa.sch.id?subject=Bantuan%20GemaQuiz';

    protected $fillable = [
        'setting_key',
        'value',
    ];

    public static function supportContactUrl(): string
    {
        return static::query()
            ->where('setting_key', self::SUPPORT_CONTACT_KEY)
            ->value('value') ?: self::DEFAULT_SUPPORT_CONTACT_URL;
    }

    public static function supportContactCardVisible(): bool
    {
        $value = static::query()
            ->where('setting_key', self::SUPPORT_CONTACT_VISIBILITY_KEY)
            ->value('value');

        return $value === null ? true : (bool) $value;
    }

    public static function supportContactCardVisibleForRole(?string $role): bool
    {
        $settingKey = match ($role) {
            'guru' => self::SUPPORT_CONTACT_GURU_VISIBILITY_KEY,
            'siswa' => self::SUPPORT_CONTACT_SISWA_VISIBILITY_KEY,
            default => null,
        };

        if ($settingKey === null) {
            return false;
        }

        $value = static::query()
            ->where('setting_key', $settingKey)
            ->value('value');

        return $value === null ? self::supportContactCardVisible() : (bool) $value;
    }
}
