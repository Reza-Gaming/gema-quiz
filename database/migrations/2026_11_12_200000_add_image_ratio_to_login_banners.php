<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_banners', function (Blueprint $table) {
            $table->string('image_ratio', 10)->default('16:9')->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('login_banners', function (Blueprint $table) {
            $table->dropColumn('image_ratio');
        });
    }
};
