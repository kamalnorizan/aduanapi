<?php

use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('the database seeder creates an admin, a regular user and the categories', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@example.com')->sole();

    expect($admin->role)->toBe('admin')
        ->and(Hash::check('password', $admin->password))->toBeTrue()
        ->and(User::where('email', 'user@example.com')->sole()->role)->toBe('user')
        ->and(Category::count())->toBe(7)
        ->and(Category::where('name', 'Jalan Raya')->exists())->toBeTrue();
});

test('running the database seeder twice does not duplicate records', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(2)
        ->and(Category::count())->toBe(7);
});
