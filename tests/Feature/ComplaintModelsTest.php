<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use App\Models\ComplaintResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a complaint belongs to its user and category', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();

    $complaint = Complaint::factory()->for($user)->for($category)->create();

    expect($complaint->user->is($user))->toBeTrue()
        ->and($complaint->category->is($category))->toBeTrue()
        ->and($user->complaints->modelKeys())->toBe([$complaint->id])
        ->and($category->complaints->modelKeys())->toBe([$complaint->id]);
});

test('a complaint has many responses and images', function () {
    $complaint = Complaint::factory()
        ->has(ComplaintResponse::factory()->count(2), 'responses')
        ->has(ComplaintImage::factory()->count(3), 'images')
        ->create();

    expect($complaint->responses)->toHaveCount(2)
        ->and($complaint->images)->toHaveCount(3)
        ->and($complaint->responses->first()->complaint->is($complaint))->toBeTrue()
        ->and($complaint->images->first()->complaint->is($complaint))->toBeTrue();
});

test('a response belongs to the user who wrote it', function () {
    $responder = User::factory()->create();

    $response = ComplaintResponse::factory()->for($responder)->create();

    expect($response->user->is($responder))->toBeTrue()
        ->and($responder->complaintResponses->modelKeys())->toBe([$response->id]);
});

test('new users and complaints receive their database defaults', function () {
    $user = User::factory()->create();
    $complaint = Complaint::factory()->create();

    expect($user->refresh()->role)->toBe('user')
        ->and($complaint->refresh()->status)->toBe('new');
});

test('deleting a model soft deletes it', function (string $modelClass) {
    $model = $modelClass::factory()->create();

    $model->delete();

    expect($modelClass::find($model->id))->toBeNull()
        ->and($modelClass::withTrashed()->find($model->id)->trashed())->toBeTrue();
})->with([
    User::class,
    Category::class,
    Complaint::class,
    ComplaintResponse::class,
    ComplaintImage::class,
]);
