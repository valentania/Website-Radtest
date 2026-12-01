<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->text('headers')->nullable();
            $table->text('auth_type_token')->nullable();
            $table->text('cookie_value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->dropColumn(['headers', 'auth_type_token', 'cookie_value']);
        });
    }
};
