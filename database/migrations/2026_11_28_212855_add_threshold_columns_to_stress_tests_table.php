<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->unsignedInteger('threshold_p95_ms')->nullable();
            $table->decimal('threshold_error_pct', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->dropColumn([
                'threshold_p95_ms',
                'threshold_error_pct',
            ]);
        });
    }
};