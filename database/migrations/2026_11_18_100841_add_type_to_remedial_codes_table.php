<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('remedial_codes', function (Blueprint $table) {
            $table->string('type', 20)->default('both')->after('code'); // remedial, susulan, both
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('remedial_codes', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
