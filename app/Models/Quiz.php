<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'subject_id',
        'class_id',
        'class_subject_id',
        'title',
        'instructions',
        'start_time',
        'end_time',
        'duration_minutes',
        'weight_mc',
        'weight_essay',
        'show_result',
        'shuffle_questions',
        'require_fullscreen',
        'max_violations',
        'shuffle_options',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'duration_minutes' => 'integer',
            'weight_mc' => 'integer',
            'weight_essay' => 'integer',
            'show_result' => 'boolean',
            'shuffle_questions' => 'boolean',
            'require_fullscreen' => 'boolean',
            'max_violations' => 'integer',
            'shuffle_options' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'quiz_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'quiz_id');
    }

    public function remedialCodes(): HasMany
    {
        return $this->hasMany(RemedialCode::class)->latest();
    }

    public function isActive(): bool
    {
        $now = Carbon::now();
        return $this->status === 'published' && $now->between($this->start_time, $this->end_time);
    }

    public function isUpcoming(): bool
    {
        return Carbon::now()->lt($this->start_time);
    }

    public function isExpired(): bool
    {
        return Carbon::now()->gt($this->end_time);
    }

    public function multipleChoiceQuestions(): HasMany
    {
        return $this->questions()->where('type', 'multiple_choice');
    }

    public function essayQuestions(): HasMany
    {
        return $this->questions()->where('type', 'essay');
    }
}

