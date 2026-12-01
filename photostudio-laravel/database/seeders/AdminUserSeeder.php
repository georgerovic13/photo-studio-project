<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account specified in PROJECT_PLAN.md
        User::query()->updateOrCreate(
            ['email' => 'admin@photostudio.local'],
            [
                'role' => UserRole::Admin,
                'first_name' => 'Studio',
                'last_name' => 'Administrator',
                'phone' => '09175550100',
                'address' => '24 Mabini Street, Quezon City, Metro Manila',
                'password' => Hash::make('Admin@12345'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Demo Client account specified in PROJECT_PLAN.md
        User::query()->updateOrCreate(
            ['email' => 'client@photostudio.local'],
            [
                'role' => UserRole::Client,
                'first_name' => 'Maria',
                'last_name' => 'Santos',
                'phone' => '09185550200',
                'address' => '15 Diamond St., Pasig City, Metro Manila',
                'password' => Hash::make('Client@12345'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Second demo client for multi-client filtering
        User::query()->updateOrCreate(
            ['email' => 'juan.delacruz@example.com'],
            [
                'role' => UserRole::Client,
                'first_name' => 'Juan',
                'last_name' => 'Dela Cruz',
                'phone' => '09195550300',
                'address' => '88 Katipunan Ave., Quezon City',
                'password' => Hash::make('Password@12345'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
