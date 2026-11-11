<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->json('request_params')->nullable()->after('duration_seconds');
            $table->string('body_type', 10)->nullable()->after('request_params');
            $table->text('request_body')->nullable()->after('body_type');
            $table->unsignedInteger('request_rate')->nullable()->after('request_body');
        });
    }

    public function down(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->dropColumn(['request_params', 'body_type', 'request_body', 'request_rate']);
        });
    }
};
