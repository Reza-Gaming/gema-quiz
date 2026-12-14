<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RemedialCode extends Model
{
    protected $fillable = [
        'quiz_id',
        'teacher_id',
        'code',
        'type',
        'expires_at',
        'is_active',
    ];

    public const TYPE_REMEDIAL = 'remedial';
    public const TYPE_SUSULAN = 'susulan';
    public const TYPE_BOTH = 'both';

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_REMEDIAL => 'Remedial',
            self::TYPE_SUSULAN => 'Ujian Susulan',
            default => 'Remedial & Susulan',
        };
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(Carbon::now());
    }

    public function isUsable(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', Carbon::now());
            });
    }

    /**
     * Buat kode 6 digit unik di antara kode yang masih aktif.
     */
    public static function generateUniqueCode(): string
    {
        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::query()->usable()->where('code', $code)->exists());

        return $code;
    }
}
