<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use App\Models\ComplaintResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('a model receives a uuid and uses it as its route key while keeping an integer primary key', function (string $modelClass) {
    $model = $modelClass::factory()->create();

    expect(Str::isUuid($model->uuid))->toBeTrue()
        ->and($model->getRouteKey())->toBe($model->uuid)
        ->and($model->refresh()->id)->toBeInt();
})->with([
    User::class,
    Category::class,
    Complaint::class,
    ComplaintResponse::class,
    ComplaintImage::class,
]);

test('two models of the same type receive different uuids', function () {
    expect(Category::factory()->create()->uuid)->not->toBe(Category::factory()->create()->uuid);
});

test('a record cannot be reached by its primary key', function (string $method, string $uri) {
    $admin = User::factory()->create(['role' => 'admin']);
    $complaint = Complaint::factory()->create();
    $image = ComplaintImage::factory()->for($complaint)->create();

    $uri = str_replace(
        ['{category}', '{complaint}', '{user}', '{image}'],
        [$complaint->category_id, $complaint->id, $complaint->user_id, $image->id],
        $uri,
    );

    $this->actingAs($admin)->{$method}($uri)->assertNotFound();

    $this->assertNotSoftDeleted($complaint);
    $this->assertNotSoftDeleted($image);
    $this->assertDatabaseHas('users', ['id' => $complaint->user_id, 'deleted_at' => null]);
    $this->assertDatabaseHas('categories', ['id' => $complaint->category_id, 'deleted_at' => null]);
})->with([
    'category edit' => ['get', '/admin/categories/{category}/edit'],
    'category update' => ['put', '/admin/categories/{category}'],
    'category delete' => ['delete', '/admin/categories/{category}'],
    'complaint show' => ['get', '/admin/complaints/{complaint}'],
    'complaint edit' => ['get', '/admin/complaints/{complaint}/edit'],
    'complaint update' => ['put', '/admin/complaints/{complaint}'],
    'complaint delete' => ['delete', '/admin/complaints/{complaint}'],
    'user show' => ['get', '/admin/users/{user}'],
    'user edit' => ['get', '/admin/users/{user}/edit'],
    'user update' => ['put', '/admin/users/{user}'],
    'user reset password' => ['put', '/admin/users/{user}/password'],
    'user delete' => ['delete', '/admin/users/{user}'],
    'user restore' => ['patch', '/admin/users/{user}/restore'],
    'image upload' => ['post', '/admin/complaints/{complaint}/images'],
    'image view' => ['get', '/admin/complaints/{complaint}/images/{image}'],
    'image delete' => ['delete', '/admin/complaints/{complaint}/images/{image}'],
]);

test('the links on a page use the uuid and not the primary key', function (string $page, string $modelClass, string $routePrefix) {
    $admin = User::factory()->create(['role' => 'admin']);
    $model = $modelClass::factory()->create();

    $this->actingAs($admin)
        ->get($page)
        ->assertOk()
        ->assertSee("{$routePrefix}/{$model->uuid}", false)
        ->assertDontSee("{$routePrefix}/{$model->id}\"", false)
        ->assertDontSee("{$routePrefix}/{$model->id}/", false);
})->with([
    'category list' => ['/admin/categories', Category::class, '/admin/categories'],
    'complaint list' => ['/admin/complaints', Complaint::class, '/admin/complaints'],
    'user list' => ['/admin/users', User::class, '/admin/users'],
    'dashboard' => ['/admin/dashboard', Complaint::class, '/admin/complaints'],
]);

test('the complaint category filter uses the category uuid', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/complaints')
        ->assertSee('value="'.$category->uuid.'"', false);
});
