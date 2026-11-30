<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('the database seeder creates an admin, a regular user and the categories', function () {
    Storage::fake(ComplaintImage::Disk);

    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@example.com')->sole();

    expect($admin->role)->toBe('admin')
        ->and(Hash::check('password', $admin->password))->toBeTrue()
        ->and(User::where('email', 'user@example.com')->sole()->role)->toBe('user')
        ->and(Category::count())->toBe(7)
        ->and(Category::where('name', 'Jalan Raya')->exists())->toBeTrue();
});

test('the database seeder creates complaints that each have responses and images', function () {
    Storage::fake(ComplaintImage::Disk);

    $this->seed(DatabaseSeeder::class);

    expect(Complaint::count())->toBe(150)
        ->and(Complaint::doesntHave('responses')->exists())->toBeFalse()
        ->and(Complaint::doesntHave('images')->exists())->toBeFalse();
});

test('running the database seeder twice does not duplicate records', function () {
    Storage::fake(ComplaintImage::Disk);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(2)
        ->and(Category::count())->toBe(7);
});
