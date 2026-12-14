<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            // true = Close Book (wajib fullscreen), false = Open Book (tanpa fullscreen).
            $table->boolean('require_fullscreen')->default(true)->after('shuffle_questions');
            // 0 = auto-submit pelanggaran nonaktif.
            $table->unsignedInteger('max_violations')->default(0)->after('require_fullscreen');
            // Acak urutan pilihan jawaban per attempt, terpisah dari acak soal.
            $table->boolean('shuffle_options')->default(false)->after('max_violations');
        });

        Schema::table('attempt_questions', function (Blueprint $table) {
            // Menyimpan urutan ID opsi jawaban yang tampil untuk attempt ini.
            $table->json('option_order')->nullable()->after('display_order');
        });
    }

    public function down(): void
    {
        Schema::table('attempt_questions', function (Blueprint $table) {
            $table->dropColumn('option_order');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['require_fullscreen', 'max_violations', 'shuffle_options']);
        });
    }
};
