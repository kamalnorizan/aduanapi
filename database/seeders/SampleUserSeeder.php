<?php

namespace Database\Seeders;

use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;

class SampleUserSeeder extends Seeder
{
    /**
     * The sample accounts, keyed by email. Each receives the factory's default password.
     *
     * @var array<string, array{name: string, role: UserRole}>
     */
    private const array Accounts = [
        'pentadbir@example.com' => ['name' => 'Pentadbir Contoh', 'role' => UserRole::Admin],
        'aminah@example.com' => ['name' => 'Siti Aminah binti Hassan', 'role' => UserRole::User],
        'faiz@example.com' => ['name' => 'Ahmad Faiz bin Razali', 'role' => UserRole::User],
        'meiling@example.com' => ['name' => 'Tan Mei Ling', 'role' => UserRole::User],
        'kumar@example.com' => ['name' => 'Kumar a/l Subramaniam', 'role' => UserRole::User],
        'nurul@example.com' => ['name' => 'Nurul Huda binti Ismail', 'role' => UserRole::User],
        'hafiz@example.com' => ['name' => 'Mohd Hafiz bin Osman', 'role' => UserRole::User],
        'weijie@example.com' => ['name' => 'Lim Wei Jie', 'role' => UserRole::User],
        'priya@example.com' => ['name' => 'Priya a/p Rajan', 'role' => UserRole::User],
        'zainab@example.com' => ['name' => 'Zainab binti Abdullah', 'role' => UserRole::User],
        'danial@example.com' => ['name' => 'Danial Iskandar bin Yusof', 'role' => UserRole::User],
    ];

    /**
     * Seed sample accounts for local development and demos.
     *
     * An email that already exists, even on a soft deleted user, is left untouched,
     * so running the seeder again never duplicates a user or resets a password.
     */
    public function run(): void
    {
        foreach (self::Accounts as $email => $account) {
            if (User::withTrashed()->where('email', $email)->doesntExist()) {
                User::factory()->create([
                    'name' => $account['name'],
                    'email' => $email,
                    'role' => $account['role'],
                ]);
            }
        }
    }
}
