<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            ['name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
            ['name' => 'Pengguna', 'email' => 'user@example.com', 'role' => 'user'],
        ];

        foreach ($users as $user) {
            if (User::withTrashed()->where('email', $user['email'])->doesntExist()) {
                User::factory()->create($user);
            }
        }
    }
}
