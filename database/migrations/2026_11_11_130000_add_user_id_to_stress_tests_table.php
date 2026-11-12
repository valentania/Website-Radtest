<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')
                ->constrained('users')->cascadeOnDelete();
        });

        // Test lama dikaitkan ke akun pertama (kalau ada)
        $firstUser = DB::table('users')->orderBy('id')->value('id');

        if ($firstUser) {
            DB::table('stress_tests')->whereNull('user_id')->update(['user_id' => $firstUser]);
        }
    }

    public function down(): void
    {
        Schema::table('stress_tests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
