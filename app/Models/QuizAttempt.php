<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'remedial_code_id',
        'student_id',
        'attempt_number',
        'started_at',
        'submitted_at',
        'status', // 'in_progress', 'submitted', 'grading_pending', 'completed'
        'mc_score',
        'essay_score',
        'final_score',
        'mc_score_override',
        'essay_score_override',
        'is_in_fullscreen',
        'violation_count',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'mc_score' => 'decimal:2',
            'essay_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'mc_score_override' => 'decimal:2',
            'essay_score_override' => 'decimal:2',
            'is_in_fullscreen' => 'boolean',
            'violation_count' => 'integer',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function remedialCode(): BelongsTo
    {
        return $this->belongsTo(RemedialCode::class);
    }

    public function isRemedial(): bool
    {
        return $this->remedial_code_id !== null;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function attemptQuestions(): HasMany
    {
        return $this->hasMany(AttemptQuestion::class)->orderBy('display_order', 'asc');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(StudentAnswer::class);
    }

    public function violations(): HasMany
    {
        return $this->hasMany(AttemptViolation::class, 'quiz_attempt_id')->latest('occurred_at');
    }

    public function isSubmitted(): bool
    {
        return in_array($this->status, ['submitted', 'grading_pending', 'completed'], true);
    }

    public function isInProgress(): bool
    {
        return $this->submitted_at === null && ! $this->isSubmitted();
    }

    public function isGradingPending(): bool
    {
        return $this->status === 'grading_pending';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Sisa detik pengerjaan berdasarkan durasi pengerjaan dan batas waktu kuis
     */
    public function remainingSeconds(): int
    {
        if ($this->isSubmitted()) {
            return 0;
        }

        $now = Carbon::now();
        // Batas waktu berdasarkan durasi sejak started_at
        $durationExpiry = $this->started_at->copy()->addMinutes($this->quiz->duration_minutes);

        // Attempt remedial/ujian susulan tetap boleh berjalan setelah end_time kuis,
        // sehingga hanya durasi pengerjaan yang menjadi batas waktunya.
        $targetExpiry = $this->isRemedial()
            ? $durationExpiry
            : ($durationExpiry->lt($this->quiz->end_time) ? $durationExpiry : $this->quiz->end_time);

        if ($now->gte($targetExpiry)) {
            return 0;
        }

        return $now->diffInSeconds($targetExpiry);
    }
}

