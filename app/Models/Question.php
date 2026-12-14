<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'type', // 'multiple_choice' or 'essay'
        'question_text',
        'topic',
        'difficulty',
        'image_path',
        'score_weight',
        'grading_guidelines',
        'rubric',
    ];

    protected function casts(): array
    {
        return [
            'score_weight' => 'decimal:2',
            'rubric' => 'array',
        ];
    }

    /**
     * Total poin maksimum dari rubrik esai (null jika tidak ada rubrik).
     */
    public function rubricMaxPoints(): ?float
    {
        if (! is_array($this->rubric) || $this->rubric === []) {
            return null;
        }

        return (float) collect($this->rubric)->sum(fn ($item) => (float) ($item['points'] ?? 0));
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class, 'question_id');
    }

    public function correctOption(): HasOne
    {
        return $this->hasOne(QuestionOption::class, 'question_id')->where('is_correct', true);
    }

    public function studentAnswers(): HasMany
    {
        return $this->hasMany(StudentAnswer::class);
    }

    public function isMultipleChoice(): bool
    {
        return $this->type === 'multiple_choice';
    }

    public function isEssay(): bool
    {
        return $this->type === 'essay';
    }
}

