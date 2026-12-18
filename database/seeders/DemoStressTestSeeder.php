<?php

namespace Database\Seeders;

use App\Models\StressTest;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoStressTestSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'demo@radtest.local')->first();

        if (!$user) {
            return;
        }

        StressTest::firstOrCreate(
            [
                'user_id' => $user->id,
                'name' => 'Demo GET Localhost',
            ],
            [
                'target_url' => 'http://127.0.0.1:8000',
                'method' => 'GET',
                'virtual_users' => 1,
                'ramp_up_seconds' => 1,
                'duration_seconds' => 5,
                'mode' => 'vu',
                'auth_type' => 'none',
                'status' => 'pending',
            ]
        );
    }
}
