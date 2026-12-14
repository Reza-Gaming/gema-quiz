<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreignId('class_subject_id')
                ->nullable()
                ->after('class_id')
                ->constrained('class_subjects')
                ->nullOnDelete();
        });

        foreach (DB::table('quizzes')->get(['id', 'teacher_id', 'class_id', 'subject_id']) as $quiz) {
            $class = DB::table('classes')->where('id', $quiz->class_id)->first(['academic_year_id']);
            $semesterId = $class
                ? DB::table('semesters')->where('academic_year_id', $class->academic_year_id)->orderBy('id')->value('id')
                : null;

            if (! $semesterId) {
                $semesterId = DB::table('semesters')->where('is_active', true)->value('id');
            }

            if (! $semesterId) {
                continue;
            }

            DB::table('class_subjects')->insertOrIgnore([
                'class_id' => $quiz->class_id,
                'subject_id' => $quiz->subject_id,
                'teacher_id' => $quiz->teacher_id,
                'semester_id' => $semesterId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $classSubjectId = DB::table('class_subjects')
                ->where('class_id', $quiz->class_id)
                ->where('subject_id', $quiz->subject_id)
                ->where('teacher_id', $quiz->teacher_id)
                ->where('semester_id', $semesterId)
                ->value('id');

            DB::table('quizzes')->where('id', $quiz->id)->update([
                'class_subject_id' => $classSubjectId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_subject_id');
        });
    }
};