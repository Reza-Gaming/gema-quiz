<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentClass extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'class_id',
    ];

    protected static function booted(): void
    {
        static::created(function (self $membership): void {
            $semester = Semester::current();
            if ($semester === null) {
                return;
            }

            $schoolClass = $membership->schoolClass;
            if ((int) $schoolClass->academic_year_id !== (int) $semester->academic_year_id) {
                return;
            }

            ClassEnrollment::query()->firstOrCreate(
                [
                    'student_id' => $membership->student_id,
                    'semester_id' => $semester->id,
                ],
                ['class_id' => $membership->class_id],
            );
        });

        static::deleted(function (self $membership): void {
            $semester = Semester::current();
            if ($semester === null) {
                return;
            }

            ClassEnrollment::query()
                ->where('student_id', $membership->student_id)
                ->where('class_id', $membership->class_id)
                ->where('semester_id', $semester->id)
                ->delete();
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
