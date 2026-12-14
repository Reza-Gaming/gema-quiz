<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    use HasFactory;

    protected $table = 'classes';

    protected $fillable = [
        'name',
        'academic_year',
        'academic_year_id',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $schoolClass): void {
            if ($schoolClass->academic_year_id === null && $schoolClass->academic_year) {
                $schoolClass->academic_year_id = AcademicYear::where('name', $schoolClass->academic_year)->value('id');
            }

            if ($schoolClass->academic_year_id !== null && ! $schoolClass->academic_year) {
                $schoolClass->academic_year = AcademicYear::whereKey($schoolClass->academic_year_id)->value('name');
            }
        });
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'student_classes', 'class_id', 'student_id')
            ->withTimestamps();
    }

    public function studentClasses(): HasMany
    {
        return $this->hasMany(StudentClass::class, 'class_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(ClassEnrollment::class, 'class_id');
    }

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'class_id');
    }

    public function academicYearRecord(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'class_id');
    }
}
