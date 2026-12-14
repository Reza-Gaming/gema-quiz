<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['academic_year_id', 'name']);
        });

        $legacyYears = DB::table('classes')
            ->whereNotNull('academic_year')
            ->distinct()
            ->pluck('academic_year')
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($legacyYears === []) {
            $legacyYears = ['2026/2027'];
        } elseif (! in_array('2026/2027', $legacyYears, true)) {
            $legacyYears[] = '2026/2027';
        }

        foreach ($legacyYears as $name) {
            DB::table('academic_years')->insertOrIgnore([
                'name' => $name,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $academicYearId = DB::table('academic_years')->where('name', $name)->value('id');
            foreach (['Ganjil', 'Genap'] as $semesterName) {
                DB::table('semesters')->insertOrIgnore([
                    'academic_year_id' => $academicYearId,
                    'name' => $semesterName,
                    'is_active' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $activeYearId = DB::table('academic_years')->where('name', '2026/2027')->value('id');
        DB::table('academic_years')->where('id', '!=', $activeYearId)->update(['is_active' => false]);
        DB::table('academic_years')->where('id', $activeYearId)->update(['is_active' => true]);

        $activeSemesterId = DB::table('semesters')
            ->where('academic_year_id', $activeYearId)
            ->where('name', 'Ganjil')
            ->value('id');
        DB::table('semesters')->update(['is_active' => false]);
        DB::table('semesters')->where('id', $activeSemesterId)->update(['is_active' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');
    }
};