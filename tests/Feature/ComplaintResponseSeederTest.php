<?php

use App\Models\Complaint;
use App\Models\ComplaintResponse;
use App\Models\User;
use Database\Seeders\ComplaintResponseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the complaint response seeder gives every complaint three to seven responses from an admin or the complainant', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $complaints = Complaint::factory()->count(5)->create(['created_at' => now()->subDays(10)]);

    $this->seed(ComplaintResponseSeeder::class);

    foreach ($complaints as $complaint) {
        $responses = $complaint->responses()->oldest()->oldest('id')->get();

        expect($responses->count())->toBeBetween(3, 7)
            ->and($responses->first()->user_id)->toBe($admin->id)
            ->and($responses->last()->user_id)->toBe($admin->id)
            ->and($responses->pluck('user_id')->diff([$admin->id, $complaint->user_id]))->toBeEmpty()
            ->and($responses->first()->created_at->isAfter($complaint->created_at))->toBeTrue()
            ->and($responses->last()->created_at->isPast())->toBeTrue();
    }
});

test('the complaint response seeder leaves a complaint that already has responses untouched', function () {
    User::factory()->create(['role' => 'admin']);
    $response = ComplaintResponse::factory()->create();

    $this->seed(ComplaintResponseSeeder::class);

    expect($response->complaint->responses()->count())->toBe(1);
});

test('the complaint response seeder seeds the default admin when there is none', function () {
    Complaint::factory()->create();

    $this->seed(ComplaintResponseSeeder::class);

    $admin = User::where('email', 'admin@example.com')->sole();

    expect(ComplaintResponse::where('user_id', $admin->id)->exists())->toBeTrue();
});
