<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'semester_id']);
            $table->index(['semester_id', 'class_id']);
        });

        Schema::create('class_enrollment_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('to_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('class_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['class_id', 'subject_id', 'teacher_id', 'semester_id'], 'class_subject_assignment_unique');
            $table->index(['semester_id', 'teacher_id']);
        });

        $memberships = DB::table('student_classes')
            ->join('classes', 'classes.id', '=', 'student_classes.class_id')
            ->get(['student_classes.student_id', 'student_classes.class_id', 'classes.academic_year_id']);

        foreach ($memberships as $membership) {
            $semesterId = DB::table('semesters')
                ->where('academic_year_id', $membership->academic_year_id)
                ->orderBy('id')
                ->value('id');

            if ($semesterId) {
                DB::table('class_enrollments')->insertOrIgnore([
                    'student_id' => $membership->student_id,
                    'class_id' => $membership->class_id,
                    'semester_id' => $semesterId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('class_enrollment_changes');
        Schema::dropIfExists('class_enrollments');
    }
};