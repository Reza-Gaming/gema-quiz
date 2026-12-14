<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('class_enrollment_changes')) {
            return;
        }

        $columns = Schema::getColumnListing('class_enrollment_changes');

        Schema::table('class_enrollment_changes', function (Blueprint $table) use ($columns): void {
            if (! in_array('student_id', $columns, true)) {
                $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            }

            if (! in_array('semester_id', $columns, true)) {
                $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            }

            if (! in_array('from_class_id', $columns, true)) {
                $table->foreignId('from_class_id')->nullable()->constrained('classes')->nullOnDelete();
            }

            if (! in_array('to_class_id', $columns, true)) {
                $table->foreignId('to_class_id')->nullable()->constrained('classes')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('class_enrollment_changes')
            || ! Schema::hasColumn('class_enrollment_changes', 'class_enrollment_id')) {
            return;
        }

        $columns = Schema::getColumnListing('class_enrollment_changes');
        $reconciledColumns = array_values(array_filter(
            ['student_id', 'semester_id', 'from_class_id', 'to_class_id'],
            fn (string $column): bool => in_array($column, $columns, true),
        ));

        if ($reconciledColumns === []) {
            return;
        }

        Schema::table('class_enrollment_changes', function (Blueprint $table) use ($reconciledColumns): void {
            foreach ($reconciledColumns as $column) {
                $table->dropForeign([$column]);
                $table->dropColumn($column);
            }
        });
    }
};
