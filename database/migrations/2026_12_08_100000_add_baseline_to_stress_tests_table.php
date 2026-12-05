<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->boolean('is_baseline')->default(false);
            $table->index(['user_id', 'is_baseline']);
        });
    }

    public function down(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'is_baseline']);
            $table->dropColumn('is_baseline');
        });
    }
};
