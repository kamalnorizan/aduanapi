<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

function apiImageOwner(): User
{
    return Sanctum::actingAs(User::factory()->create());
}

function apiStoredImage(Complaint $complaint): ComplaintImage
{
    $path = UploadedFile::fake()->image('gambar.jpg')->store("complaints/{$complaint->id}", 'local');

    return ComplaintImage::factory()->for($complaint)->create(['image_path' => $path]);
}

test('a user can submit a complaint with several images in one request', function () {
    apiImageOwner();

    $response = $this->post('/api/v1/complaints', [
        'category_uuid' => Category::factory()->create()->uuid,
        'title' => 'Lampu jalan tidak menyala',
        'description' => 'Sudah seminggu gelap.',
        'images' => [UploadedFile::fake()->image('satu.jpg'), UploadedFile::fake()->image('dua.png')],
    ], ['Accept' => 'application/json']);

    $complaint = Complaint::sole();
    $response->assertCreated()->assertJsonCount(2, 'data.images');
    expect($complaint->images)->toHaveCount(2);
    $complaint->images->each(fn (ComplaintImage $image) => Storage::disk('local')->assertExists($image->image_path));
});

test('a complaint is not created when one of its images is not an accepted image', function () {
    apiImageOwner();

    $this->post('/api/v1/complaints', [
        'category_uuid' => Category::factory()->create()->uuid,
        'title' => 'Lampu jalan tidak menyala',
        'description' => 'Sudah seminggu gelap.',
        'images' => [UploadedFile::fake()->create('skrip.php', 10, 'application/x-php')],
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['images.0' => 'Fail mestilah gambar JPG, PNG atau WebP.']);

    $this->assertDatabaseCount('complaints', 0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('a user can add images to their new complaint and receives all of its images', function () {
    $complaint = Complaint::factory()->for(apiImageOwner())->create();
    apiStoredImage($complaint);

    $this->post("/api/v1/complaints/{$complaint->uuid}/images", [
        'images' => [UploadedFile::fake()->image('tambahan.jpg')],
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure(['data' => [['uuid', 'url', 'url_expires_at', 'created_at']]]);

    expect($complaint->images()->count())->toBe(2);
});

test('adding images rejects invalid uploads', function (array $images, string $field, string $message) {
    $complaint = Complaint::factory()->for(apiImageOwner())->create();

    $this->post("/api/v1/complaints/{$complaint->uuid}/images", ['images' => $images], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);

    $this->assertDatabaseCount('complaint_images', 0);
})->with([
    'no image' => [fn () => [], 'images', 'Sila pilih sekurang-kurangnya satu gambar.'],
    'pdf document' => [fn () => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')], 'images.0', 'Fail mestilah gambar JPG, PNG atau WebP.'],
    'image larger than 2 MB' => [fn () => [UploadedFile::fake()->image('besar.jpg')->size(2049)], 'images.0', 'Setiap gambar tidak boleh melebihi 2 MB.'],
    'more than three images' => [fn () => array_map(fn (int $number) => UploadedFile::fake()->image("gambar-{$number}.jpg"), range(1, 4)), 'images', 'Maksimum 3 gambar bagi setiap muat naik.'],
]);

test('images cannot be added to or deleted from the complaint of another user', function () {
    apiImageOwner();
    $complaint = Complaint::factory()->create();
    $image = apiStoredImage($complaint);

    $this->post("/api/v1/complaints/{$complaint->uuid}/images", [
        'images' => [UploadedFile::fake()->image('tambahan.jpg')],
    ], ['Accept' => 'application/json'])->assertNotFound();
    $this->deleteJson("/api/v1/complaints/{$complaint->uuid}/images/{$image->uuid}")->assertNotFound();

    $this->assertNotSoftDeleted($image);
    $this->assertDatabaseCount('complaint_images', 1);
});

test('images cannot be added to or deleted from a complaint that is no longer new', function () {
    $complaint = Complaint::factory()->for(apiImageOwner())->create(['status' => 'in_progress']);
    $image = apiStoredImage($complaint);

    $this->post("/api/v1/complaints/{$complaint->uuid}/images", [
        'images' => [UploadedFile::fake()->image('tambahan.jpg')],
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->deleteJson("/api/v1/complaints/{$complaint->uuid}/images/{$image->uuid}")->assertForbidden();

    $this->assertNotSoftDeleted($image);
    $this->assertDatabaseCount('complaint_images', 1);
});

test('a user can soft delete an image of their new complaint', function () {
    $complaint = Complaint::factory()->for(apiImageOwner())->create();
    $image = apiStoredImage($complaint);

    $this->deleteJson("/api/v1/complaints/{$complaint->uuid}/images/{$image->uuid}")->assertNoContent();

    $this->assertSoftDeleted($image);
    Storage::disk('local')->assertExists($image->image_path);
});

test('an image cannot be deleted through a complaint it does not belong to', function () {
    $user = apiImageOwner();
    $image = apiStoredImage(Complaint::factory()->for($user)->create());
    $otherComplaint = Complaint::factory()->for($user)->create();

    $this->deleteJson("/api/v1/complaints/{$otherComplaint->uuid}/images/{$image->uuid}")->assertNotFound();

    $this->assertNotSoftDeleted($image);
});

test('the complaint details give each image a temporary signed url that works without a token', function () {
    $complaint = Complaint::factory()->for(apiImageOwner())->create();
    $image = apiStoredImage($complaint);

    $url = $this->getJson("/api/v1/complaints/{$complaint->uuid}")
        ->assertOk()
        ->assertJsonPath('data.images.0.uuid', $image->uuid)
        ->assertJsonMissingPath('data.images.0.image_path')
        ->json('data.images.0.url');

    Auth::forgetGuards();

    expect($url)->toContain("/api/v1/complaints/{$complaint->uuid}/images/{$image->uuid}")
        ->and($url)->toContain('signature=');
    $this->get($url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('an image url is refused without a valid signature or after it expires', function () {
    $complaint = Complaint::factory()->for(apiImageOwner())->create();
    $image = apiStoredImage($complaint);
    $url = $this->getJson("/api/v1/complaints/{$complaint->uuid}")->json('data.images.0.url');

    $this->getJson("/api/v1/complaints/{$complaint->uuid}/images/{$image->uuid}")->assertForbidden();
    $this->getJson($url.'0')->assertForbidden();

    $this->travel(31)->minutes();

    $this->getJson($url)->assertForbidden();
});

test('a signed image url stops working once the image is soft deleted', function () {
    $complaint = Complaint::factory()->for(apiImageOwner())->create();
    $image = apiStoredImage($complaint);
    $url = $this->getJson("/api/v1/complaints/{$complaint->uuid}")->json('data.images.0.url');

    $image->delete();

    $this->getJson($url)->assertNotFound();
});

test('a guest receives 401 from the image upload and delete endpoints', function () {
    $complaint = Complaint::factory()->create();
    $image = apiStoredImage($complaint);

    $this->postJson("/api/v1/complaints/{$complaint->uuid}/images")->assertUnauthorized();
    $this->deleteJson("/api/v1/complaints/{$complaint->uuid}/images/{$image->uuid}")->assertUnauthorized();

    $this->assertNotSoftDeleted($image);
});
