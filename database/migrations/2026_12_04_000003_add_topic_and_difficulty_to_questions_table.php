<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('topic', 120)->nullable()->after('question_text');
            $table->string('difficulty', 20)->nullable()->after('topic');
            $table->index('topic');
            $table->index('difficulty');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex(['topic']);
            $table->dropIndex(['difficulty']);
            $table->dropColumn(['topic', 'difficulty']);
        });
    }
};
