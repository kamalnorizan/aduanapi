<?php

use App\Models\Complaint;
use App\Models\ComplaintImage;
use Database\Seeders\ComplaintImageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('the complaint image seeder gives every complaint one to three stored jpeg images', function () {
    Storage::fake(ComplaintImage::Disk);
    $complaints = Complaint::factory()->count(5)->create();

    $this->seed(ComplaintImageSeeder::class);

    foreach ($complaints as $complaint) {
        $images = $complaint->images()->get();

        expect($images->count())->toBeBetween(1, 3);

        foreach ($images as $image) {
            expect($image->image_path)->toStartWith("complaints/{$complaint->id}/")
                ->and(Storage::disk(ComplaintImage::Disk)->mimeType($image->image_path))->toBe('image/jpeg');
        }
    }
});

test('the complaint image seeder leaves a complaint that already has images untouched', function () {
    Storage::fake(ComplaintImage::Disk);
    $image = ComplaintImage::factory()->create();

    $this->seed(ComplaintImageSeeder::class);

    expect($image->complaint->images()->count())->toBe(1);
    Storage::disk(ComplaintImage::Disk)->assertDirectoryEmpty('complaints');
});
