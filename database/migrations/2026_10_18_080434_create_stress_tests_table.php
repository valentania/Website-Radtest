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
        Schema::create('stress_tests', function (Blueprint $table) {
            $table->id();

            //Konfigurasi test
            $table->string('name');
            $table->string('target_url', 2048);
            $table->string('method', 10)->default('GET');
            $table->unsignedInteger('virtual_users')->default(10);
            $table->unsignedInteger('ramp_up_seconds')->default(10);
            $table->unsignedInteger('duration_seconds')->default(60); // Duration in seconds

            //Status pending, running, completed, failed, stopped
            $table->string('status', 20)->default('pending');

            //Hasil dari JMeter (null = belum ada hasil)
            $table->unsignedBigInteger('total_requests')->nullable();
            $table->unsignedBigInteger('successful_requests')->nullable();
            $table->unsignedBigInteger('failed_requests')->nullable();
            $table->decimal('avg_response_time_ms', 12, 2)->nullable();
            $table->decimal('max_response_time_ms', 12, 2)->nullable();
            $table->decimal('throughput', 12, 2)->nullable(); // request per detik
            $table->decimal('error_rate', 5, 2)->nullable(); // persen

            //Informasi eksekusi JMeter
            $table->string('jmx_path')->nullable();
            $table->string('jtl_path')->nullable();
            $table->unsignedInteger('process_id')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stress_tests');
    }
};
