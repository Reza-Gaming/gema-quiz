<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EssayGrade extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_answer_id',
        'teacher_id',
        'score',
        'teacher_feedback',
        'rubric_scores',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'rubric_scores' => 'array',
            'graded_at' => 'datetime',
        ];
    }

    public function studentAnswer(): BelongsTo
    {
        return $this->belongsTo(StudentAnswer::class, 'student_answer_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}

