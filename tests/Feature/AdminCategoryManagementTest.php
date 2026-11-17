<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function categoryAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('the index lists categories with their description', function () {
    Category::factory()->create(['name' => 'Jalan Raya', 'description' => 'Jalan berlubang atau rosak.']);

    $this->actingAs(categoryAdmin())
        ->get('/admin/categories')
        ->assertOk()
        ->assertViewIs('admin.categories.index')
        ->assertSeeTextInOrder(['Jalan Raya', 'Jalan berlubang atau rosak.']);
});

test('the index does not list soft deleted categories', function () {
    Category::factory()->create(['name' => 'Kategori Lama'])->delete();

    $this->actingAs(categoryAdmin())
        ->get('/admin/categories')
        ->assertDontSeeText('Kategori Lama');
});

test('the index paginates ten categories per page ordered by name', function () {
    foreach (range(1, 11) as $number) {
        Category::factory()->create(['name' => sprintf('Kategori %02d', $number)]);
    }
    $admin = categoryAdmin();

    $this->actingAs($admin)
        ->get('/admin/categories')
        ->assertViewHas('categories', fn ($categories) => $categories->pluck('name')->all() === [
            'Kategori 01', 'Kategori 02', 'Kategori 03', 'Kategori 04', 'Kategori 05',
            'Kategori 06', 'Kategori 07', 'Kategori 08', 'Kategori 09', 'Kategori 10',
        ]);

    $this->actingAs($admin)
        ->get('/admin/categories?page=2')
        ->assertViewHas('categories', fn ($categories) => $categories->pluck('name')->all() === ['Kategori 11']);
});

test('the index search filters categories by part of the name', function () {
    Category::factory()->create(['name' => 'Lampu Jalan']);
    Category::factory()->create(['name' => 'Bekalan Air']);

    $this->actingAs(categoryAdmin())
        ->get('/admin/categories?search=lampu')
        ->assertViewHas('categories', fn ($categories) => $categories->pluck('name')->all() === ['Lampu Jalan']);
});

test('the index shows an empty state when the search matches nothing', function () {
    Category::factory()->create(['name' => 'Lampu Jalan']);

    $this->actingAs(categoryAdmin())
        ->get('/admin/categories?search=tiada')
        ->assertOk()
        ->assertSeeText('Tiada kategori ditemui');
});

test('the index escapes html in a category name', function () {
    Category::factory()->create(['name' => '<script>alert("xss")</script>']);

    $this->actingAs(categoryAdmin())
        ->get('/admin/categories')
        ->assertDontSee('<script>alert("xss")</script>', false);
});

test('an admin can view the create form', function () {
    $this->actingAs(categoryAdmin())
        ->get('/admin/categories/create')
        ->assertOk()
        ->assertViewIs('admin.categories.create');
});

test('an admin can create a category', function () {
    $this->actingAs(categoryAdmin())
        ->post('/admin/categories', ['name' => 'Pokok Tumbang', 'description' => 'Pokok tumbang di jalan.'])
        ->assertRedirect('/admin/categories')
        ->assertSessionHas('success', 'Kategori berjaya ditambah.');

    $this->assertDatabaseHas('categories', [
        'name' => 'Pokok Tumbang',
        'description' => 'Pokok tumbang di jalan.',
        'deleted_at' => null,
    ]);
});

test('a category can be created without a description', function () {
    $this->actingAs(categoryAdmin())
        ->post('/admin/categories', ['name' => 'Pokok Tumbang', 'description' => ''])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', ['name' => 'Pokok Tumbang', 'description' => null]);
});

test('creating a category requires a name', function () {
    $this->actingAs(categoryAdmin())
        ->post('/admin/categories', ['name' => ''])
        ->assertSessionHasErrors(['name' => 'Sila masukkan nama kategori.']);

    $this->assertDatabaseCount('categories', 0);
});

test('a category name longer than 150 characters is rejected', function () {
    $this->actingAs(categoryAdmin())
        ->post('/admin/categories', ['name' => str_repeat('a', 151)])
        ->assertSessionHasErrors(['name' => 'Nama kategori tidak boleh melebihi 150 aksara.']);

    $this->assertDatabaseCount('categories', 0);
});

test('a category name of exactly 150 characters is accepted', function () {
    $this->actingAs(categoryAdmin())
        ->post('/admin/categories', ['name' => str_repeat('a', 150)])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('categories', 1);
});

test('a category name already in use is rejected', function () {
    Category::factory()->create(['name' => 'Jalan Raya']);

    $this->actingAs(categoryAdmin())
        ->post('/admin/categories', ['name' => 'Jalan Raya'])
        ->assertSessionHasErrors([
            'name' => 'Nama kategori ini telah digunakan, termasuk oleh kategori yang telah dipadam.',
        ]);

    $this->assertDatabaseCount('categories', 1);
});

test('a category name used by a soft deleted category is rejected', function () {
    Category::factory()->create(['name' => 'Jalan Raya'])->delete();

    $this->actingAs(categoryAdmin())
        ->post('/admin/categories', ['name' => 'Jalan Raya'])
        ->assertSessionHasErrors('name');

    $this->assertDatabaseCount('categories', 1);
});

test('an admin can view the edit form with the current values', function () {
    $category = Category::factory()->create(['name' => 'Jalan Raya']);

    $this->actingAs(categoryAdmin())
        ->get("/admin/categories/{$category->uuid}/edit")
        ->assertOk()
        ->assertViewIs('admin.categories.edit')
        ->assertSee('value="Jalan Raya"', false);
});

test('an admin can update a category', function () {
    $category = Category::factory()->create(['name' => 'Jalan Raya', 'description' => 'Lama']);

    $this->actingAs(categoryAdmin())
        ->put("/admin/categories/{$category->uuid}", ['name' => 'Jalan dan Lorong', 'description' => 'Baharu'])
        ->assertRedirect('/admin/categories')
        ->assertSessionHas('success', 'Kategori berjaya dikemaskini.');

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Jalan dan Lorong',
        'description' => 'Baharu',
    ]);
});

test('a category can be updated while keeping its own name', function () {
    $category = Category::factory()->create(['name' => 'Jalan Raya']);

    $this->actingAs(categoryAdmin())
        ->put("/admin/categories/{$category->uuid}", ['name' => 'Jalan Raya', 'description' => 'Baharu'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', ['id' => $category->id, 'description' => 'Baharu']);
});

test('a category cannot be renamed to the name of another category', function () {
    Category::factory()->create(['name' => 'Lampu Jalan']);
    $category = Category::factory()->create(['name' => 'Jalan Raya']);

    $this->actingAs(categoryAdmin())
        ->put("/admin/categories/{$category->uuid}", ['name' => 'Lampu Jalan'])
        ->assertSessionHasErrors('name');

    $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Jalan Raya']);
});

test('editing or updating a soft deleted category returns 404', function () {
    $category = Category::factory()->create();
    $category->delete();
    $admin = categoryAdmin();

    $this->actingAs($admin)->get("/admin/categories/{$category->uuid}/edit")->assertNotFound();
    $this->actingAs($admin)->put("/admin/categories/{$category->uuid}", ['name' => 'Nama Baharu'])->assertNotFound();
});

test('an admin can soft delete a category without complaints', function () {
    $category = Category::factory()->create();

    $this->actingAs(categoryAdmin())
        ->delete("/admin/categories/{$category->uuid}")
        ->assertRedirect('/admin/categories')
        ->assertSessionHas('success', 'Kategori berjaya dipadam.');

    $this->assertSoftDeleted($category);
});

test('a category with active complaints cannot be deleted', function () {
    $category = Category::factory()->create(['name' => 'Jalan Raya']);
    Complaint::factory()->for($category)->create();

    $this->actingAs(categoryAdmin())
        ->delete("/admin/categories/{$category->uuid}")
        ->assertRedirect('/admin/categories')
        ->assertSessionHas('error', 'Kategori "Jalan Raya" tidak boleh dipadam kerana masih mempunyai aduan aktif.');

    $this->assertNotSoftDeleted($category);
});

test('a category whose complaints are all soft deleted can be deleted', function () {
    $category = Category::factory()->create();
    Complaint::factory()->for($category)->create()->delete();

    $this->actingAs(categoryAdmin())
        ->delete("/admin/categories/{$category->uuid}")
        ->assertSessionHas('success');

    $this->assertSoftDeleted($category);
});

test('a guest is redirected to the login page from every category route', function (string $method, string $uri) {
    $category = Category::factory()->create();

    $this->{$method}(str_replace('{id}', $category->uuid, $uri))
        ->assertRedirect('/admin/login');

    $this->assertNotSoftDeleted($category);
})->with('category routes');

test('a regular user receives 403 from every category route', function (string $method, string $uri) {
    $category = Category::factory()->create(['name' => 'Jalan Raya']);
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)
        ->{$method}(str_replace('{id}', $category->uuid, $uri), ['name' => 'Diubah'])
        ->assertForbidden();

    $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Jalan Raya', 'deleted_at' => null]);
    $this->assertDatabaseCount('categories', 1);
})->with('category routes');

dataset('category routes', [
    'index' => ['get', '/admin/categories'],
    'create' => ['get', '/admin/categories/create'],
    'store' => ['post', '/admin/categories'],
    'edit' => ['get', '/admin/categories/{id}/edit'],
    'update' => ['put', '/admin/categories/{id}'],
    'destroy' => ['delete', '/admin/categories/{id}'],
]);
