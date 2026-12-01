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
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->string('auth_type', 10)->default('none');
        });
    }

    public function down(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->dropColumn('auth_type');
        });
    }
};
