<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function apiComplainant(string $role = 'user'): User
{
    return Sanctum::actingAs(User::factory()->create(['role' => $role]));
}

/**
 * @return array<string, mixed>
 */
function apiComplaintPayload(array $overrides = []): array
{
    return [
        'category_uuid' => Category::factory()->create()->uuid,
        'title' => 'Lampu jalan tidak menyala',
        'description' => 'Lampu jalan di hadapan rumah sudah seminggu tidak menyala.',
        'location' => 'Jalan Mawar 3',
        ...$overrides,
    ];
}

test('a user sees only their own complaints, newest first', function () {
    $user = apiComplainant();
    Complaint::factory()->for($user)->create(['title' => 'Aduan lama', 'created_at' => now()->subDay()]);
    Complaint::factory()->for($user)->create(['title' => 'Aduan baharu']);
    Complaint::factory()->for($user)->create(['title' => 'Aduan dipadam'])->delete();
    Complaint::factory()->create(['title' => 'Aduan orang lain']);

    $this->getJson('/api/v1/complaints')
        ->assertOk()
        ->assertJsonPath('data.*.title', ['Aduan baharu', 'Aduan lama'])
        ->assertJsonPath('meta.total', 2);
});

test('an admin using the app also sees only their own complaints', function () {
    $admin = apiComplainant('admin');
    Complaint::factory()->for($admin)->create(['title' => 'Aduan admin']);
    Complaint::factory()->create(['title' => 'Aduan orang lain']);

    $this->getJson('/api/v1/complaints')
        ->assertOk()
        ->assertJsonPath('data.*.title', ['Aduan admin']);
});

test('a listed complaint exposes the uuid, status, category and image count but not internal keys', function () {
    $user = apiComplainant();
    $category = Category::factory()->create(['name' => 'Lampu Jalan']);
    $complaint = Complaint::factory()->for($user)->for($category)->create(['status' => 'in_progress']);

    $this->getJson('/api/v1/complaints')
        ->assertOk()
        ->assertJsonPath('data.0.uuid', $complaint->uuid)
        ->assertJsonPath('data.0.status', 'in_progress')
        ->assertJsonPath('data.0.status_label', 'Dalam Proses')
        ->assertJsonPath('data.0.category.uuid', $category->uuid)
        ->assertJsonPath('data.0.category.name', 'Lampu Jalan')
        ->assertJsonPath('data.0.images_count', 0)
        ->assertJsonMissingPath('data.0.id')
        ->assertJsonMissingPath('data.0.user_id')
        ->assertJsonMissingPath('data.0.category_id');
});

test('the complaint list paginates ten per page by default and accepts a page size', function () {
    $user = apiComplainant();
    Complaint::factory()->for($user)->for(Category::factory()->create())->count(11)->create();

    $this->getJson('/api/v1/complaints')
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson('/api/v1/complaints?per_page=5&page=3')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.per_page', 5);

    $this->getJson('/api/v1/complaints?per_page=500')
        ->assertJsonPath('meta.per_page', 50);
});

test('the complaint list filters by category, status and title', function (string $query, array $expectedTitles) {
    $user = apiComplainant();
    $roads = Category::factory()->create(['name' => 'Jalan Raya']);
    Complaint::factory()->for($user)->for($roads)->create(['title' => 'Jalan berlubang', 'status' => 'resolved', 'created_at' => now()->subDays(2)]);
    Complaint::factory()->for($user)->for($roads)->create(['title' => 'Bahu jalan runtuh', 'created_at' => now()->subDay()]);
    Complaint::factory()->for($user)->create(['title' => 'Paip bocor']);

    $this->getJson('/api/v1/complaints?'.str_replace('{roads}', $roads->uuid, $query))
        ->assertOk()
        ->assertJsonPath('data.*.title', $expectedTitles);
})->with([
    'category' => ['category={roads}', ['Bahu jalan runtuh', 'Jalan berlubang']],
    'status' => ['status=resolved', ['Jalan berlubang']],
    'title' => ['search=paip', ['Paip bocor']],
    'combined' => ['category={roads}&status=new&search=jalan', ['Bahu jalan runtuh']],
    'unknown status is ignored' => ['status=pending', ['Paip bocor', 'Bahu jalan runtuh', 'Jalan berlubang']],
]);

test('a user can submit a complaint which belongs to them and starts with the new status', function () {
    $user = apiComplainant();
    $payload = apiComplaintPayload();

    $response = $this->postJson('/api/v1/complaints', $payload);

    $complaint = Complaint::sole();
    $response->assertCreated()
        ->assertJsonPath('data.uuid', $complaint->uuid)
        ->assertJsonPath('data.title', 'Lampu jalan tidak menyala')
        ->assertJsonPath('data.status', 'new')
        ->assertJsonPath('data.status_label', 'Baharu')
        ->assertJsonPath('data.category.uuid', $payload['category_uuid'])
        ->assertJsonPath('data.images', [])
        ->assertJsonPath('data.responses', []);
    expect($complaint->user_id)->toBe($user->id)
        ->and($complaint->location)->toBe('Jalan Mawar 3');
});

test('a complainant or status submitted with a new complaint is ignored', function () {
    $user = apiComplainant();
    $otherUser = User::factory()->create();

    $this->postJson('/api/v1/complaints', apiComplaintPayload([
        'user_id' => $otherUser->id,
        'user_uuid' => $otherUser->uuid,
        'status' => 'resolved',
    ]))->assertCreated();

    $this->assertDatabaseHas('complaints', ['user_id' => $user->id, 'status' => 'new']);
});

test('submitting a complaint rejects invalid input', function (array $overrides, string $field, string $message) {
    apiComplainant();

    $this->postJson('/api/v1/complaints', apiComplaintPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);

    $this->assertDatabaseCount('complaints', 0);
})->with([
    'missing category' => [['category_uuid' => ''], 'category_uuid', 'Sila pilih kategori.'],
    'category given as a primary key' => [['category_uuid' => '1'], 'category_uuid', 'Kategori yang dipilih tidak sah.'],
    'unknown category' => [['category_uuid' => '01a1e869-4806-7e87-951f-c1f4da3ebe59'], 'category_uuid', 'Kategori yang dipilih tidak wujud.'],
    'missing title' => [['title' => ''], 'title', 'Sila masukkan tajuk aduan.'],
    'long title' => [['title' => str_repeat('a', 256)], 'title', 'Tajuk aduan tidak boleh melebihi 255 aksara.'],
    'missing description' => [['description' => ''], 'description', 'Sila masukkan butiran aduan.'],
]);

test('a complaint cannot be filed under a soft deleted category', function () {
    apiComplainant();
    $category = Category::factory()->create();
    $category->delete();

    $this->postJson('/api/v1/complaints', apiComplaintPayload(['category_uuid' => $category->uuid]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category_uuid' => 'Kategori yang dipilih tidak wujud.']);
});

test('a user can view their complaint with its responses in the order they were written', function () {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create();
    $officer = User::factory()->create(['name' => 'Pegawai Aduan', 'role' => 'admin']);
    $first = ComplaintResponse::factory()->for($complaint)->for($officer)->create(['message' => 'Aduan diterima.', 'created_at' => now()->subHour()]);
    ComplaintResponse::factory()->for($complaint)->for($officer)->create(['message' => 'Kerja pembaikan dijadualkan.']);

    $this->getJson("/api/v1/complaints/{$complaint->uuid}")
        ->assertOk()
        ->assertJsonPath('data.uuid', $complaint->uuid)
        ->assertJsonPath('data.responses.*.message', ['Aduan diterima.', 'Kerja pembaikan dijadualkan.'])
        ->assertJsonPath('data.responses.0.uuid', $first->uuid)
        ->assertJsonPath('data.responses.0.responder_name', 'Pegawai Aduan')
        ->assertJsonMissingPath('data.responses.0.user_id')
        ->assertJsonMissingPath('data.responses.0.user');
});

test('the complaint of another user returns 404 for every action, even for an admin', function (string $role, string $method) {
    apiComplainant($role);
    $complaint = Complaint::factory()->create(['title' => 'Tajuk asal']);

    $this->{$method}("/api/v1/complaints/{$complaint->uuid}", ['title' => 'Diubah'])
        ->assertNotFound();

    $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'title' => 'Tajuk asal', 'deleted_at' => null]);
})->with(['user', 'admin'])->with(['getJson', 'putJson', 'patchJson', 'deleteJson']);

test('a complaint cannot be reached by its primary key or after it is soft deleted', function () {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create();
    $deletedComplaint = Complaint::factory()->for($user)->create();
    $deletedComplaint->delete();

    $this->getJson("/api/v1/complaints/{$complaint->id}")->assertNotFound();
    $this->getJson("/api/v1/complaints/{$deletedComplaint->uuid}")->assertNotFound();
});

test('a user can update their complaint while it is new', function () {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create();
    $category = Category::factory()->create();

    $this->putJson("/api/v1/complaints/{$complaint->uuid}", [
        'category_uuid' => $category->uuid,
        'title' => 'Tajuk dikemaskini',
        'description' => 'Butiran dikemaskini.',
        'location' => null,
    ])
        ->assertOk()
        ->assertJsonPath('data.title', 'Tajuk dikemaskini')
        ->assertJsonPath('data.category.uuid', $category->uuid);

    $this->assertDatabaseHas('complaints', [
        'id' => $complaint->id,
        'category_id' => $category->id,
        'title' => 'Tajuk dikemaskini',
        'description' => 'Butiran dikemaskini.',
        'location' => null,
        'status' => 'new',
    ]);
});

test('a partial update changes only the submitted fields', function () {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create(['description' => 'Butiran asal.']);

    $this->patchJson("/api/v1/complaints/{$complaint->uuid}", ['title' => 'Tajuk baharu'])->assertOk();

    $this->assertDatabaseHas('complaints', [
        'id' => $complaint->id,
        'title' => 'Tajuk baharu',
        'description' => 'Butiran asal.',
        'category_id' => $complaint->category_id,
    ]);
});

test('a user cannot change the status or owner of their complaint', function () {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create();

    $this->patchJson("/api/v1/complaints/{$complaint->uuid}", [
        'status' => 'resolved',
        'user_id' => User::factory()->create()->id,
    ])->assertOk();

    $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'status' => 'new', 'user_id' => $user->id]);
});

test('updating a complaint rejects invalid input', function () {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create(['title' => 'Tajuk asal']);

    $this->patchJson("/api/v1/complaints/{$complaint->uuid}", ['title' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title' => 'Sila masukkan tajuk aduan.']);

    $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'title' => 'Tajuk asal']);
});

test('a complaint that is no longer new cannot be updated and returns 403', function (string $status) {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create(['title' => 'Tajuk asal', 'status' => $status]);

    $this->patchJson("/api/v1/complaints/{$complaint->uuid}", ['title' => 'Diubah'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Aduan yang sedang diproses atau telah selesai tidak boleh dikemaskini.');

    $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'title' => 'Tajuk asal']);
})->with(['in_progress', 'resolved']);

test('a user can soft delete their complaint while it is new', function () {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create();

    $this->deleteJson("/api/v1/complaints/{$complaint->uuid}")->assertNoContent();

    $this->assertSoftDeleted($complaint);
});

test('a complaint that is no longer new cannot be deleted and returns 403', function (string $status) {
    $user = apiComplainant();
    $complaint = Complaint::factory()->for($user)->create(['status' => $status]);

    $this->deleteJson("/api/v1/complaints/{$complaint->uuid}")
        ->assertForbidden()
        ->assertJsonPath('message', 'Aduan yang sedang diproses atau telah selesai tidak boleh dipadam.');

    $this->assertNotSoftDeleted($complaint);
})->with(['in_progress', 'resolved']);
