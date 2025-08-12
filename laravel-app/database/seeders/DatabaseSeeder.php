<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create default leave types
        LeaveType::create([
            'name' => 'Annual Leave',
            'code' => 'AL',
            'description' => 'Annual vacation leave',
            'max_days_per_year' => 25,
            'color' => '#3b82f6'
        ]);

        LeaveType::create([
            'name' => 'Sick Leave',
            'code' => 'SL',
            'description' => 'Medical leave for illness',
            'max_days_per_year' => 10,
            'color' => '#ef4444'
        ]);

        LeaveType::create([
            'name' => 'Personal Leave',
            'code' => 'PL',
            'description' => 'Personal time off',
            'max_days_per_year' => 5,
            'color' => '#8b5cf6'
        ]);

        LeaveType::create([
            'name' => 'Maternity Leave',
            'code' => 'ML',
            'description' => 'Maternity and parental leave',
            'max_days_per_year' => 90,
            'color' => '#ec4899'
        ]);

        // Create admin user
        User::create([
            'name' => 'System Administrator',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Create moderator user
        User::create([
            'name' => 'John Moderator',
            'email' => 'moderator@example.com',
            'password' => bcrypt('password'),
            'role' => 'moderator',
            'email_verified_at' => now(),
        ]);

        // Create employee user
        User::create([
            'name' => 'Jane Employee',
            'email' => 'employee@example.com',
            'password' => bcrypt('password'),
            'role' => 'employee',
            'email_verified_at' => now(),
        ]);
    }
}