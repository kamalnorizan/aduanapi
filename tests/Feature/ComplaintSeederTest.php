<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Database\Seeders\ComplaintSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the complaint seeder creates 150 complaints for the existing regular users and categories', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'user']);
    $category = Category::factory()->create();

    $this->seed(ComplaintSeeder::class);

    expect(Complaint::count())->toBe(150)
        ->and(Complaint::where('user_id', $user->id)->where('category_id', $category->id)->count())->toBe(150)
        ->and(Complaint::where('user_id', $admin->id)->exists())->toBeFalse()
        ->and(Complaint::whereNotIn('status', ['new', 'in_progress', 'resolved'])->exists())->toBeFalse()
        ->and(Complaint::where('created_at', '>', now())->exists())->toBeFalse()
        ->and(User::count())->toBe(2)
        ->and(Category::count())->toBe(1);
});

test('the complaint seeder seeds the sample users and the categories when there are none', function () {
    $this->seed(ComplaintSeeder::class);

    expect(User::where('role', 'user')->count())->toBe(10)
        ->and(Category::count())->toBe(7)
        ->and(Complaint::count())->toBe(150);
});
