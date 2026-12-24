
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->longText('targets')->nullable();
            $table->json('target_results')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->dropColumn(['targets', 'target_results']);
        });
    }
};
