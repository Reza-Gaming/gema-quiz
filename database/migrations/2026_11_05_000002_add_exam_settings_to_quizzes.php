<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            // Tampilkan nilai akhir ke siswa segera setelah ujian dikumpulkan.
            $table->boolean('show_result')->default(true);
            // Acak urutan soal dengan Fisher-Yates untuk attempt baru.
            $table->boolean('shuffle_questions')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['show_result', 'shuffle_questions']);
        });
    }
};
