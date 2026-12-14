<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('essay_grades', function (Blueprint $table) {
            $table->json('rubric_scores')->nullable()->after('teacher_feedback');
        });
    }

    public function down(): void
    {
        Schema::table('essay_grades', function (Blueprint $table) {
            $table->dropColumn('rubric_scores');
        });
    }
};
