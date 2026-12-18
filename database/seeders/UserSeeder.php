<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'demo@radtest.local'],
            [
                'name' => 'RADTEST Demo',
                'password' => 'RadtestDemo2026!',
                'email_verified_at' => now(),
            ]
        );
    }
}