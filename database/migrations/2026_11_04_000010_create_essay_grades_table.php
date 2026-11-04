<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('essay_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_answer_id')->constrained('student_answers')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
            $table->decimal('score', 8, 2);
            $table->text('teacher_feedback')->nullable();
            $table->dateTime('graded_at');
            $table->timestamps();

            $table->unique('student_answer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('essay_grades');
    }
};

