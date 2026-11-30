<?php

use App\Models\User;
use Database\Seeders\SampleUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('the sample user seeder creates one admin and ten regular users', function () {
    $this->seed(SampleUserSeeder::class);

    $admin = User::where('email', 'pentadbir@example.com')->sole();

    expect(User::where('role', 'admin')->count())->toBe(1)
        ->and(User::where('role', 'user')->count())->toBe(10)
        ->and($admin->role)->toBe('admin')
        ->and(Str::isUuid($admin->uuid))->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeTrue();
});

test('a seeded sample admin can log in to the admin panel', function () {
    $this->seed(SampleUserSeeder::class);

    $this->post('/admin/login', ['email' => 'pentadbir@example.com', 'password' => 'password'])
        ->assertRedirect('/admin/dashboard');
});

test('running the sample user seeder twice does not duplicate users', function () {
    $this->seed(SampleUserSeeder::class);
    $this->seed(SampleUserSeeder::class);

    expect(User::count())->toBe(11);
});

test('the sample user seeder leaves an existing account and its password untouched', function () {
    $existing = User::factory()->create([
        'email' => 'pentadbir@example.com',
        'name' => 'Nama Asal',
        'password' => 'kata-laluan-sendiri',
    ]);

    $this->seed(SampleUserSeeder::class);

    expect($existing->refresh()->name)->toBe('Nama Asal')
        ->and(Hash::check('kata-laluan-sendiri', $existing->password))->toBeTrue()
        ->and(User::count())->toBe(11);
});

test('the sample user seeder does not recreate a soft deleted account', function () {
    User::factory()->create(['email' => 'aminah@example.com'])->delete();

    $this->seed(SampleUserSeeder::class);

    expect(User::withTrashed()->where('email', 'aminah@example.com')->count())->toBe(1)
        ->and(User::where('email', 'aminah@example.com')->exists())->toBeFalse();
});
