<?php

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('an authenticated user receives the active categories ordered by name', function () {
    $water = Category::factory()->create(['name' => 'Bekalan Air', 'description' => 'Paip bocor.']);
    $roads = Category::factory()->create(['name' => 'Jalan Raya', 'description' => null]);
    Category::factory()->create(['name' => 'Kategori Lama'])->delete();
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/categories')
        ->assertOk()
        ->assertExactJson(['data' => [
            ['uuid' => $water->uuid, 'name' => 'Bekalan Air', 'description' => 'Paip bocor.'],
            ['uuid' => $roads->uuid, 'name' => 'Jalan Raya', 'description' => null],
        ]]);
});
