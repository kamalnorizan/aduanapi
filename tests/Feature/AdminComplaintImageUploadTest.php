<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

function imageAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function storedComplaintImage(Complaint $complaint): ComplaintImage
{
    $path = UploadedFile::fake()->image('gambar.jpg')->store("complaints/{$complaint->id}", 'local');

    return ComplaintImage::factory()->for($complaint)->create(['image_path' => $path]);
}

/**
 * @return array<string, mixed>
 */
function newComplaintWithImages(array $images): array
{
    return [
        'user_id' => User::factory()->create()->id,
        'category_id' => Category::factory()->create()->id,
        'title' => 'Lampu jalan tidak menyala',
        'description' => 'Lampu jalan di hadapan rumah sudah seminggu tidak menyala.',
        'images' => $images,
    ];
}

test('an admin can create a complaint with several images in one step', function () {
    $response = $this->actingAs(imageAdmin())->post('/admin/complaints', newComplaintWithImages([
        UploadedFile::fake()->image('satu.jpg'),
        UploadedFile::fake()->image('dua.png'),
    ]));

    $complaint = Complaint::sole();
    $response->assertRedirect("/admin/complaints/{$complaint->uuid}")
        ->assertSessionHas('success', 'Aduan berjaya ditambah.');
    expect($complaint->images)->toHaveCount(2);
    $complaint->images->each(function (ComplaintImage $image) use ($complaint) {
        expect($image->image_path)->toStartWith("complaints/{$complaint->id}/");
        Storage::disk('local')->assertExists($image->image_path);
    });
});

test('the create complaint form accepts several image files', function () {
    $this->actingAs(imageAdmin())
        ->get('/admin/complaints/create')
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="images[]"', false)
        ->assertSee('multiple', false);
});

test('a complaint is not created when one of its images is not an accepted image', function () {
    $this->actingAs(imageAdmin())
        ->post('/admin/complaints', newComplaintWithImages([
            UploadedFile::fake()->image('sah.jpg'),
            UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]))
        ->assertSessionHasErrors(['images.1' => 'Fail mestilah gambar JPG, PNG atau WebP.']);

    $this->assertDatabaseCount('complaints', 0);
    $this->assertDatabaseCount('complaint_images', 0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('a complaint is not created with more than three images', function () {
    $this->actingAs(imageAdmin())
        ->post('/admin/complaints', newComplaintWithImages(
            array_map(fn (int $number) => UploadedFile::fake()->image("gambar-{$number}.jpg"), range(1, 4))
        ))
        ->assertSessionHasErrors(['images' => 'Maksimum 3 gambar bagi setiap muat naik.']);

    $this->assertDatabaseCount('complaints', 0);
});

test('images submitted while updating a complaint are ignored', function () {
    $complaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->put("/admin/complaints/{$complaint->uuid}", [
            ...newComplaintWithImages([UploadedFile::fake()->image('lampu.jpg')]),
            'status' => 'new',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('complaint_images', 0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('an admin can upload an image for a complaint', function () {
    $complaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->post("/admin/complaints/{$complaint->uuid}/images", [
            'images' => [UploadedFile::fake()->image('lampu.jpg')],
        ])
        ->assertRedirect("/admin/complaints/{$complaint->uuid}")
        ->assertSessionHas('success', 'Gambar berjaya dimuat naik.');

    $image = ComplaintImage::sole();

    expect($image->complaint_id)->toBe($complaint->id)
        ->and($image->image_path)->toStartWith("complaints/{$complaint->id}/")
        ->and($image->image_path)->toEndWith('.jpg');
    Storage::disk('local')->assertExists($image->image_path);
});

test('an admin can upload several images at once', function () {
    $complaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->post("/admin/complaints/{$complaint->uuid}/images", [
            'images' => [
                UploadedFile::fake()->image('satu.jpg'),
                UploadedFile::fake()->image('dua.png'),
                UploadedFile::fake()->image('tiga.webp'),
            ],
        ])
        ->assertSessionHasNoErrors();

    expect($complaint->images()->count())->toBe(3);
    $complaint->images->each(fn (ComplaintImage $image) => Storage::disk('local')->assertExists($image->image_path));
});

test('an uploaded image is stored under a generated name, not the name sent by the browser', function () {
    $complaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())->post("/admin/complaints/{$complaint->uuid}/images", [
        'images' => [UploadedFile::fake()->image('../../nama-asal.jpg')],
    ]);

    expect(ComplaintImage::sole()->image_path)->not->toContain('nama-asal')
        ->and(ComplaintImage::sole()->image_path)->not->toContain('..');
});

test('uploading without selecting an image is rejected', function () {
    $complaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->post("/admin/complaints/{$complaint->uuid}/images", [])
        ->assertSessionHasErrors(['images' => 'Sila pilih sekurang-kurangnya satu gambar.']);

    $this->assertDatabaseCount('complaint_images', 0);
});

test('uploading more than three images at once is rejected', function () {
    $complaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->post("/admin/complaints/{$complaint->uuid}/images", [
            'images' => array_map(fn (int $number) => UploadedFile::fake()->image("gambar-{$number}.jpg"), range(1, 4)),
        ])
        ->assertSessionHasErrors(['images' => 'Maksimum 3 gambar bagi setiap muat naik.']);

    $this->assertDatabaseCount('complaint_images', 0);
});

test('an upload that is not an accepted image is rejected', function (UploadedFile $file, string $message) {
    $complaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->post("/admin/complaints/{$complaint->uuid}/images", ['images' => [$file]])
        ->assertSessionHasErrors(['images.0' => $message]);

    $this->assertDatabaseCount('complaint_images', 0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'pdf document' => [fn () => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'), 'Fail mestilah gambar JPG, PNG atau WebP.'],
    'php script' => [fn () => UploadedFile::fake()->create('skrip.php', 10, 'application/x-php'), 'Fail mestilah gambar JPG, PNG atau WebP.'],
    'text file named as jpg' => [fn () => UploadedFile::fake()->create('palsu.jpg', 10, 'text/plain'), 'Fail mestilah gambar JPG, PNG atau WebP.'],
    'gif image' => [fn () => UploadedFile::fake()->image('animasi.gif'), 'Fail mestilah gambar JPG, PNG atau WebP.'],
    'image larger than 2 MB' => [fn () => UploadedFile::fake()->image('besar.jpg')->size(2049), 'Setiap gambar tidak boleh melebihi 2 MB.'],
]);

test('images cannot be uploaded to a soft deleted complaint', function () {
    $complaint = Complaint::factory()->create();
    $complaint->delete();

    $this->actingAs(imageAdmin())
        ->post("/admin/complaints/{$complaint->uuid}/images", ['images' => [UploadedFile::fake()->image('lampu.jpg')]])
        ->assertNotFound();

    $this->assertDatabaseCount('complaint_images', 0);
});

test('the complaint details show its images and the upload form', function () {
    $complaint = Complaint::factory()->create();
    $image = storedComplaintImage($complaint);

    $this->actingAs(imageAdmin())
        ->get("/admin/complaints/{$complaint->uuid}")
        ->assertOk()
        ->assertSeeText('Gambar Aduan (1)')
        ->assertSee('src="'.route('admin.complaints.images.show', [$complaint, $image]).'"', false)
        ->assertSee('enctype="multipart/form-data"', false);
});

test('the complaint details show an empty state when there are no images', function () {
    $complaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->get("/admin/complaints/{$complaint->uuid}")
        ->assertSeeText(['Gambar Aduan (0)', 'Belum ada gambar']);
});

test('an admin can view a stored image', function () {
    $complaint = Complaint::factory()->create();
    $image = storedComplaintImage($complaint);

    $this->actingAs(imageAdmin())
        ->get("/admin/complaints/{$complaint->uuid}/images/{$image->uuid}")
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('an image is not served through a complaint it does not belong to', function () {
    $image = storedComplaintImage(Complaint::factory()->create());
    $otherComplaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->get("/admin/complaints/{$otherComplaint->uuid}/images/{$image->uuid}")
        ->assertNotFound();
});

test('viewing an image returns 404 when its file is missing or the image is soft deleted', function () {
    $complaint = Complaint::factory()->create();
    $imageWithoutFile = ComplaintImage::factory()->for($complaint)->create();
    $deletedImage = storedComplaintImage($complaint);
    $deletedImage->delete();
    $admin = imageAdmin();

    $this->actingAs($admin)->get("/admin/complaints/{$complaint->uuid}/images/{$imageWithoutFile->uuid}")->assertNotFound();
    $this->actingAs($admin)->get("/admin/complaints/{$complaint->uuid}/images/{$deletedImage->uuid}")->assertNotFound();
});

test('an admin can soft delete an image and its file is kept', function () {
    $complaint = Complaint::factory()->create();
    $image = storedComplaintImage($complaint);

    $this->actingAs(imageAdmin())
        ->delete("/admin/complaints/{$complaint->uuid}/images/{$image->uuid}")
        ->assertRedirect("/admin/complaints/{$complaint->uuid}")
        ->assertSessionHas('success', 'Gambar berjaya dipadam.');

    $this->assertSoftDeleted($image);
    Storage::disk('local')->assertExists($image->image_path);
});

test('an image cannot be deleted through a complaint it does not belong to', function () {
    $image = storedComplaintImage(Complaint::factory()->create());
    $otherComplaint = Complaint::factory()->create();

    $this->actingAs(imageAdmin())
        ->delete("/admin/complaints/{$otherComplaint->uuid}/images/{$image->uuid}")
        ->assertNotFound();

    $this->assertNotSoftDeleted($image);
});

test('a guest is redirected to the login page from every image route', function (string $method, string $uri) {
    $complaint = Complaint::factory()->create();
    $image = storedComplaintImage($complaint);

    $this->{$method}(str_replace(['{complaint}', '{image}'], [$complaint->uuid, $image->uuid], $uri), [
        'images' => [UploadedFile::fake()->image('lampu.jpg')],
    ])->assertRedirect('/admin/login');

    $this->assertNotSoftDeleted($image);
    $this->assertDatabaseCount('complaint_images', 1);
})->with('image routes');

test('a regular user receives 403 from every image route', function (string $method, string $uri) {
    $complaint = Complaint::factory()->create();
    $image = storedComplaintImage($complaint);
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)
        ->{$method}(str_replace(['{complaint}', '{image}'], [$complaint->uuid, $image->uuid], $uri), [
            'images' => [UploadedFile::fake()->image('lampu.jpg')],
        ])
        ->assertForbidden();

    $this->assertNotSoftDeleted($image);
    $this->assertDatabaseCount('complaint_images', 1);
})->with('image routes');

dataset('image routes', [
    'upload' => ['post', '/admin/complaints/{complaint}/images'],
    'view' => ['get', '/admin/complaints/{complaint}/images/{image}'],
    'delete' => ['delete', '/admin/complaints/{complaint}/images/{image}'],
]);
