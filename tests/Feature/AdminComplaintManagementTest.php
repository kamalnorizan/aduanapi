<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function complaintAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

/**
 * @return array<string, mixed>
 */
function complaintPayload(array $overrides = []): array
{
    return [
        'user_id' => User::factory()->create()->id,
        'category_id' => Category::factory()->create()->id,
        'title' => 'Lampu jalan tidak menyala',
        'description' => 'Lampu jalan di hadapan rumah sudah seminggu tidak menyala.',
        'location' => 'Jalan Mawar 3',
        ...$overrides,
    ];
}

test('the index lists complaints with the complainant, category and status', function () {
    Complaint::factory()
        ->for(User::factory()->create(['name' => 'Siti Aminah']))
        ->for(Category::factory()->create(['name' => 'Lampu Jalan']))
        ->create(['title' => 'Lampu jalan tidak menyala', 'status' => 'in_progress']);

    $this->actingAs(complaintAdmin())
        ->get('/admin/complaints')
        ->assertOk()
        ->assertViewIs('admin.complaints.index')
        ->assertSeeTextInOrder(['Lampu jalan tidak menyala', 'Siti Aminah', 'Lampu Jalan', 'Dalam Proses']);
});

test('the index eager loads the complainant and category', function () {
    Complaint::factory()->count(2)->create();

    $this->actingAs(complaintAdmin())
        ->get('/admin/complaints')
        ->assertViewHas('complaints', fn ($complaints) => $complaints->every(
            fn (Complaint $complaint) => $complaint->relationLoaded('user') && $complaint->relationLoaded('category')
        ));
});

test('the index does not list soft deleted complaints', function () {
    Complaint::factory()->create(['title' => 'Aduan yang dipadam'])->delete();

    $this->actingAs(complaintAdmin())
        ->get('/admin/complaints')
        ->assertDontSeeText('Aduan yang dipadam')
        ->assertSeeText('Belum ada aduan');
});

test('the index paginates ten complaints per page, newest first', function () {
    $complainant = User::factory()->create();
    $category = Category::factory()->create();

    foreach (range(1, 11) as $number) {
        Complaint::factory()->for($complainant)->for($category)->create([
            'title' => "Aduan nombor {$number}",
            'created_at' => now()->subDays(12 - $number),
        ]);
    }
    $admin = complaintAdmin();

    $this->actingAs($admin)
        ->get('/admin/complaints')
        ->assertViewHas('complaints', fn ($complaints) => $complaints->pluck('title')->all() === [
            'Aduan nombor 11', 'Aduan nombor 10', 'Aduan nombor 9', 'Aduan nombor 8', 'Aduan nombor 7',
            'Aduan nombor 6', 'Aduan nombor 5', 'Aduan nombor 4', 'Aduan nombor 3', 'Aduan nombor 2',
        ]);

    $this->actingAs($admin)
        ->get('/admin/complaints?page=2')
        ->assertViewHas('complaints', fn ($complaints) => $complaints->pluck('title')->all() === ['Aduan nombor 1']);
});

test('the index filters complaints by category', function () {
    $roads = Category::factory()->create();
    Complaint::factory()->for($roads)->create(['title' => 'Jalan berlubang']);
    Complaint::factory()->create(['title' => 'Paip bocor']);

    $this->actingAs(complaintAdmin())
        ->get("/admin/complaints?category={$roads->uuid}")
        ->assertViewHas('complaints', fn ($complaints) => $complaints->pluck('title')->all() === ['Jalan berlubang']);
});

test('the index filters complaints by status', function () {
    Complaint::factory()->create(['title' => 'Aduan baharu']);
    Complaint::factory()->create(['title' => 'Aduan selesai', 'status' => 'resolved']);

    $this->actingAs(complaintAdmin())
        ->get('/admin/complaints?status=resolved')
        ->assertViewHas('complaints', fn ($complaints) => $complaints->pluck('title')->all() === ['Aduan selesai']);
});

test('the index ignores a status filter that is not an allowed status', function () {
    Complaint::factory()->create(['title' => 'Aduan baharu']);

    $this->actingAs(complaintAdmin())
        ->get('/admin/complaints?status=pending')
        ->assertViewHas('complaints', fn ($complaints) => $complaints->pluck('title')->all() === ['Aduan baharu']);
});

test('the index search filters complaints by part of the title', function () {
    Complaint::factory()->create(['title' => 'Lampu jalan tidak menyala']);
    Complaint::factory()->create(['title' => 'Paip bocor']);

    $this->actingAs(complaintAdmin())
        ->get('/admin/complaints?search=lampu')
        ->assertViewHas('complaints', fn ($complaints) => $complaints->pluck('title')->all() === ['Lampu jalan tidak menyala']);
});

test('the index combines the category, status and title filters', function () {
    $roads = Category::factory()->create();
    Complaint::factory()->for($roads)->create(['title' => 'Jalan berlubang besar', 'status' => 'resolved']);
    Complaint::factory()->for($roads)->create(['title' => 'Jalan berlubang kecil']);
    Complaint::factory()->for($roads)->create(['title' => 'Bahu jalan runtuh', 'status' => 'resolved']);
    Complaint::factory()->create(['title' => 'Jalan berlubang lain', 'status' => 'resolved']);

    $this->actingAs(complaintAdmin())
        ->get("/admin/complaints?category={$roads->uuid}&status=resolved&search=berlubang")
        ->assertViewHas('complaints', fn ($complaints) => $complaints->pluck('title')->all() === ['Jalan berlubang besar']);
});

test('an admin can view the create form', function () {
    $this->actingAs(complaintAdmin())
        ->get('/admin/complaints/create')
        ->assertOk()
        ->assertViewIs('admin.complaints.create');
});

test('an admin can create a complaint which starts with the new status', function () {
    $payload = complaintPayload();

    $response = $this->actingAs(complaintAdmin())->post('/admin/complaints', $payload);

    $complaint = Complaint::sole();
    $response->assertRedirect("/admin/complaints/{$complaint->uuid}")
        ->assertSessionHas('success', 'Aduan berjaya ditambah.');
    $this->assertDatabaseHas('complaints', [...$payload, 'status' => 'new', 'deleted_at' => null]);
});

test('a status submitted while creating a complaint is ignored', function () {
    $this->actingAs(complaintAdmin())
        ->post('/admin/complaints', complaintPayload(['status' => 'resolved']))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('complaints', ['status' => 'new']);
});

test('a complaint can be created without a location', function () {
    $this->actingAs(complaintAdmin())
        ->post('/admin/complaints', complaintPayload(['location' => '']))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('complaints', ['location' => null]);
});

test('creating a complaint requires a complainant, category, title and description', function () {
    $this->actingAs(complaintAdmin())
        ->post('/admin/complaints', [])
        ->assertSessionHasErrors([
            'user_id' => 'Sila pilih pengadu.',
            'category_id' => 'Sila pilih kategori.',
            'title' => 'Sila masukkan tajuk aduan.',
            'description' => 'Sila masukkan butiran aduan.',
        ]);

    $this->assertDatabaseCount('complaints', 0);
});

test('a complaint is rejected when the complainant does not exist', function () {
    $this->actingAs(complaintAdmin())
        ->post('/admin/complaints', complaintPayload(['user_id' => 999999]))
        ->assertSessionHasErrors(['user_id' => 'Pengadu yang dipilih tidak wujud.']);

    $this->assertDatabaseCount('complaints', 0);
});

test('a complaint is rejected when the complainant is soft deleted', function () {
    $deletedUser = User::factory()->create();
    $deletedUser->delete();

    $this->actingAs(complaintAdmin())
        ->post('/admin/complaints', complaintPayload(['user_id' => $deletedUser->id]))
        ->assertSessionHasErrors('user_id');

    $this->assertDatabaseCount('complaints', 0);
});

test('a complaint is rejected when the category does not exist', function () {
    $this->actingAs(complaintAdmin())
        ->post('/admin/complaints', complaintPayload(['category_id' => 999999]))
        ->assertSessionHasErrors(['category_id' => 'Kategori yang dipilih tidak wujud.']);

    $this->assertDatabaseCount('complaints', 0);
});

test('a complaint is rejected when the category is soft deleted', function () {
    $deletedCategory = Category::factory()->create();
    $deletedCategory->delete();

    $this->actingAs(complaintAdmin())
        ->post('/admin/complaints', complaintPayload(['category_id' => $deletedCategory->id]))
        ->assertSessionHasErrors('category_id');

    $this->assertDatabaseCount('complaints', 0);
});

test('a complaint title longer than 255 characters is rejected', function () {
    $this->actingAs(complaintAdmin())
        ->post('/admin/complaints', complaintPayload(['title' => str_repeat('a', 256)]))
        ->assertSessionHasErrors(['title' => 'Tajuk aduan tidak boleh melebihi 255 aksara.']);

    $this->assertDatabaseCount('complaints', 0);
});

test('an admin can view the details of a complaint', function () {
    $complaint = Complaint::factory()
        ->for(User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.com']))
        ->for(Category::factory()->create(['name' => 'Lampu Jalan']))
        ->create([
            'title' => 'Lampu jalan tidak menyala',
            'description' => 'Sudah seminggu gelap.',
            'location' => 'Jalan Mawar 3',
            'status' => 'resolved',
        ]);

    $this->actingAs(complaintAdmin())
        ->get("/admin/complaints/{$complaint->uuid}")
        ->assertOk()
        ->assertViewIs('admin.complaints.show')
        ->assertSeeText([
            'Lampu jalan tidak menyala', 'Selesai', 'Sudah seminggu gelap.', 'Jalan Mawar 3',
            'Siti Aminah', 'siti@example.com', 'Lampu Jalan',
        ]);
});

test('the complaint details escape html in the description', function () {
    $complaint = Complaint::factory()->create(['description' => '<script>alert("xss")</script>']);

    $this->actingAs(complaintAdmin())
        ->get("/admin/complaints/{$complaint->uuid}")
        ->assertDontSee('<script>alert("xss")</script>', false);
});

test('viewing, editing, updating or deleting a soft deleted complaint returns 404', function () {
    $complaint = Complaint::factory()->create();
    $complaint->delete();
    $admin = complaintAdmin();

    $this->actingAs($admin)->get("/admin/complaints/{$complaint->uuid}")->assertNotFound();
    $this->actingAs($admin)->get("/admin/complaints/{$complaint->uuid}/edit")->assertNotFound();
    $this->actingAs($admin)->put("/admin/complaints/{$complaint->uuid}", complaintPayload(['status' => 'new']))->assertNotFound();
    $this->actingAs($admin)->delete("/admin/complaints/{$complaint->uuid}")->assertNotFound();
});

test('an admin can view the edit form with the current values', function () {
    $complaint = Complaint::factory()->create(['title' => 'Lampu jalan tidak menyala']);

    $this->actingAs(complaintAdmin())
        ->get("/admin/complaints/{$complaint->uuid}/edit")
        ->assertOk()
        ->assertViewIs('admin.complaints.edit')
        ->assertSee('value="Lampu jalan tidak menyala"', false);
});

test('an admin can update a complaint and its status', function () {
    $complaint = Complaint::factory()->create();
    $payload = complaintPayload(['title' => 'Tajuk dikemaskini', 'status' => 'in_progress']);

    $this->actingAs(complaintAdmin())
        ->put("/admin/complaints/{$complaint->uuid}", $payload)
        ->assertRedirect("/admin/complaints/{$complaint->uuid}")
        ->assertSessionHas('success', 'Aduan berjaya dikemaskini.');

    $this->assertDatabaseHas('complaints', ['id' => $complaint->id, ...$payload]);
});

test('updating a complaint rejects a status that is not allowed', function (mixed $status, string $message) {
    $complaint = Complaint::factory()->create();

    $this->actingAs(complaintAdmin())
        ->put("/admin/complaints/{$complaint->uuid}", complaintPayload(['status' => $status]))
        ->assertSessionHasErrors(['status' => $message]);

    $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'status' => 'new']);
})->with([
    'unknown status' => ['pending', 'Status aduan yang dipilih tidak sah.'],
    'missing status' => ['', 'Sila pilih status aduan.'],
]);

test('a complaint keeps a soft deleted complainant when it is updated', function () {
    $complainant = User::factory()->create();
    $complaint = Complaint::factory()->for($complainant)->create();
    $complainant->delete();

    $this->actingAs(complaintAdmin())
        ->put("/admin/complaints/{$complaint->uuid}", complaintPayload([
            'user_id' => $complainant->id,
            'status' => 'resolved',
        ]))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('complaints', [
        'id' => $complaint->id,
        'user_id' => $complainant->id,
        'status' => 'resolved',
    ]);
});

test('a complaint cannot be reassigned to a different soft deleted complainant', function () {
    $complaint = Complaint::factory()->create();
    $deletedUser = User::factory()->create();
    $deletedUser->delete();

    $this->actingAs(complaintAdmin())
        ->put("/admin/complaints/{$complaint->uuid}", complaintPayload([
            'user_id' => $deletedUser->id,
            'status' => 'new',
        ]))
        ->assertSessionHasErrors('user_id');

    $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'user_id' => $complaint->user_id]);
});

test('an admin can soft delete a complaint', function () {
    $complaint = Complaint::factory()->create();

    $this->actingAs(complaintAdmin())
        ->delete("/admin/complaints/{$complaint->uuid}")
        ->assertRedirect('/admin/complaints')
        ->assertSessionHas('success', 'Aduan berjaya dipadam.');

    $this->assertSoftDeleted($complaint);
});

test('a guest is redirected to the login page from every complaint route', function (string $method, string $uri) {
    $complaint = Complaint::factory()->create();

    $this->{$method}(str_replace('{id}', $complaint->uuid, $uri))
        ->assertRedirect('/admin/login');

    $this->assertNotSoftDeleted($complaint);
})->with('complaint routes');

test('a regular user receives 403 from every complaint route', function (string $method, string $uri) {
    $complaint = Complaint::factory()->create(['title' => 'Tajuk asal']);
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)
        ->{$method}(str_replace('{id}', $complaint->uuid, $uri), ['title' => 'Diubah'])
        ->assertForbidden();

    $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'title' => 'Tajuk asal', 'deleted_at' => null]);
    $this->assertDatabaseCount('complaints', 1);
})->with('complaint routes');

dataset('complaint routes', [
    'index' => ['get', '/admin/complaints'],
    'create' => ['get', '/admin/complaints/create'],
    'store' => ['post', '/admin/complaints'],
    'show' => ['get', '/admin/complaints/{id}'],
    'edit' => ['get', '/admin/complaints/{id}/edit'],
    'update' => ['put', '/admin/complaints/{id}'],
    'destroy' => ['delete', '/admin/complaints/{id}'],
]);
