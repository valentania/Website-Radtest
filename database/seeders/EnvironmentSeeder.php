<?php

namespace Database\Seeders;

use App\Models\Environment;
use App\Models\User;
use Illuminate\Database\Seeder;

class EnvironmentSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'demo@radtest.local')->first();

        if (!$user) {
            return;
        }

        Environment::updateOrCreate(
            [
                'user_id' => $user->id,
                'name' => 'Local Development',
            ],
            [
                'base_url' => 'http://127.0.0.1:8000',
                'token' => null,
            ]
        );
    }
}