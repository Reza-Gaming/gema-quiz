<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained('quiz_attempts')->onDelete('cascade');
            $table->foreignId('question_id')->constrained('questions')->onDelete('cascade');
            $table->unsignedInteger('display_order'); // Urutan hasil acak Fisher-Yates
            $table->timestamps();

            $table->unique(['quiz_attempt_id', 'question_id']);
            $table->unique(['quiz_attempt_id', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_questions');
    }
};

