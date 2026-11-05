<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->boolean('is_in_fullscreen')->default(true)->after('status');
            $table->unsignedInteger('violation_count')->default(0)->after('is_in_fullscreen');
            $table->dateTime('last_activity_at')->nullable()->after('violation_count');
        });

        Schema::create('attempt_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained('quiz_attempts')->onDelete('cascade');
            $table->string('violation_type', 50); // 'exit_fullscreen', 'tab_switch'
            $table->text('description')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_violations');

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['is_in_fullscreen', 'violation_count', 'last_activity_at']);
        });
    }
};

