<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->unsignedInteger('think_min_ms')->nullable();
            $table->unsignedInteger('think_max_ms')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->dropColumn(['think_min_ms', 'think_max_ms']);
        });
    }
};
