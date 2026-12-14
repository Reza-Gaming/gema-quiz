<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('class_enrollment_changes')) {
            return;
        }

        $columns = collect(Schema::getColumns('class_enrollment_changes'))
            ->keyBy('name');
        $legacyColumns = ['class_enrollment_id', 'from_classroom_id', 'to_classroom_id'];
        $columnsToRelax = collect($legacyColumns)
            ->filter(fn (string $column): bool => isset($columns[$column]) && ! $columns[$column]['nullable'])
            ->values()
            ->all();

        if ($columnsToRelax === []) {
            return;
        }

        Schema::table('class_enrollment_changes', function (Blueprint $table) use ($columnsToRelax): void {
            foreach ($columnsToRelax as $column) {
                $table->unsignedBigInteger($column)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('class_enrollment_changes')) {
            return;
        }

        $columns = collect(Schema::getColumns('class_enrollment_changes'))
            ->keyBy('name');
        $legacyColumns = collect(['class_enrollment_id', 'from_classroom_id', 'to_classroom_id'])
            ->filter(fn (string $column): bool => isset($columns[$column]) && $columns[$column]['nullable'])
            ->values()
            ->all();

        foreach ($legacyColumns as $column) {
            if (DB::table('class_enrollment_changes')->whereNull($column)->exists()) {
                throw new \RuntimeException("Cannot make {$column} required while null history values exist.");
            }
        }

        if ($legacyColumns === []) {
            return;
        }

        Schema::table('class_enrollment_changes', function (Blueprint $table) use ($legacyColumns): void {
            foreach ($legacyColumns as $column) {
                $table->unsignedBigInteger($column)->nullable(false)->change();
            }
        });
    }
};
