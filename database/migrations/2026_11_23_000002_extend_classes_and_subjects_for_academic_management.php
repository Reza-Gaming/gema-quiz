<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('academic_year_id')
                ->nullable()
                ->after('academic_year')
                ->constrained('academic_years')
                ->nullOnDelete();
        });

        foreach (DB::table('classes')->get(['id', 'academic_year']) as $class) {
            $academicYearId = DB::table('academic_years')
                ->where('name', $class->academic_year ?: '2026/2027')
                ->value('id');

            DB::table('classes')->where('id', $class->id)->update([
                'academic_year_id' => $academicYearId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_year_id');
        });
    }
};