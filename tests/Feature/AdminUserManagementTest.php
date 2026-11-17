<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function userAdmin(array $attributes = []): User
{
    return User::factory()->create(['role' => 'admin', ...$attributes]);
}

/**
 * @return array<string, mixed>
 */
function userPayload(array $overrides = []): array
{
    return [
        'name' => 'Ahmad Faiz',
        'email' => 'ahmad@example.com',
        'password' => 'rahsia-baharu-123',
        'password_confirmation' => 'rahsia-baharu-123',
        'role' => 'user',
        ...$overrides,
    ];
}

test('an admin can view the user list with id, name, email, role and status', function () {
    $user = User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.com']);

    $this->actingAs(userAdmin())
        ->get('/admin/users')
        ->assertOk()
        ->assertViewIs('admin.users.index')
        ->assertSeeTextInOrder([(string) $user->id, 'Siti Aminah', 'siti@example.com', 'Pengguna', 'Aktif']);
});

test('the user list paginates ten users per page, newest first', function () {
    $admin = userAdmin(['name' => 'Pengguna 00', 'created_at' => now()->subDays(20)]);

    foreach (range(1, 10) as $number) {
        User::factory()->create([
            'name' => sprintf('Pengguna %02d', $number),
            'created_at' => now()->subDays(11 - $number),
        ]);
    }

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertViewHas('users', fn ($users) => $users->pluck('name')->all() === [
            'Pengguna 10', 'Pengguna 09', 'Pengguna 08', 'Pengguna 07', 'Pengguna 06',
            'Pengguna 05', 'Pengguna 04', 'Pengguna 03', 'Pengguna 02', 'Pengguna 01',
        ]);

    $this->actingAs($admin)
        ->get('/admin/users?page=2')
        ->assertViewHas('users', fn ($users) => $users->pluck('name')->all() === ['Pengguna 00']);
});

test('the user list search matches the name or the email', function (string $search) {
    $admin = userAdmin(['name' => 'Admin Utama', 'email' => 'utama@example.com']);
    User::factory()->create(['name' => 'Siti Aminah', 'email' => 'pengadu@example.com']);

    $this->actingAs($admin)
        ->get("/admin/users?search={$search}")
        ->assertViewHas('users', fn ($users) => $users->pluck('name')->all() === ['Siti Aminah']);
})->with([
    'part of the name' => ['aminah'],
    'part of the email' => ['pengadu'],
]);

test('the user list search does not reveal soft deleted users', function () {
    User::factory()->create(['name' => 'Siti Aminah'])->delete();

    $this->actingAs(userAdmin())
        ->get('/admin/users?search=Siti')
        ->assertViewHas('users', fn ($users) => $users->isEmpty());
});

test('the user list filters by role', function () {
    $admin = userAdmin(['name' => 'Admin Utama']);
    User::factory()->create(['name' => 'Siti Aminah']);

    $this->actingAs($admin)
        ->get('/admin/users?role=admin')
        ->assertViewHas('users', fn ($users) => $users->pluck('name')->all() === ['Admin Utama']);
});

test('the user list filters by account status', function (string $query, array $expectedNames) {
    $admin = userAdmin(['name' => 'Admin Utama', 'created_at' => now()->subDay()]);
    User::factory()->create(['name' => 'Bekas Pengguna'])->delete();

    $this->actingAs($admin)
        ->get("/admin/users{$query}")
        ->assertViewHas('users', fn ($users) => $users->pluck('name')->all() === $expectedNames);
})->with([
    'active by default' => ['', ['Admin Utama']],
    'active' => ['?status=active', ['Admin Utama']],
    'soft deleted' => ['?status=deleted', ['Bekas Pengguna']],
    'all' => ['?status=all', ['Bekas Pengguna', 'Admin Utama']],
]);

test('an admin can view the create form', function () {
    $this->actingAs(userAdmin())
        ->get('/admin/users/create')
        ->assertOk()
        ->assertViewIs('admin.users.create');
});

test('an admin can create a user', function () {
    $response = $this->actingAs(userAdmin())->post('/admin/users', userPayload(['role' => 'admin']));

    $user = User::where('email', 'ahmad@example.com')->sole();
    $response->assertRedirect("/admin/users/{$user->uuid}")
        ->assertSessionHas('success', 'Pengguna berjaya ditambah.');
    expect($user->name)->toBe('Ahmad Faiz')
        ->and($user->role)->toBe('admin')
        ->and($user->trashed())->toBeFalse();
});

test('a user is created with the user role when no role is submitted', function () {
    $this->actingAs(userAdmin())
        ->post('/admin/users', userPayload(['role' => '']))
        ->assertSessionHasNoErrors();

    expect(User::where('email', 'ahmad@example.com')->sole()->role)->toBe('user');
});

test('the password of a created user is stored hashed', function () {
    $this->actingAs(userAdmin())->post('/admin/users', userPayload());

    $storedPassword = User::where('email', 'ahmad@example.com')->sole()->password;

    expect($storedPassword)->not->toBe('rahsia-baharu-123')
        ->and(Hash::check('rahsia-baharu-123', $storedPassword))->toBeTrue();
});

test('creating a user with a duplicate email is rejected', function () {
    User::factory()->create(['email' => 'ahmad@example.com']);

    $this->actingAs(userAdmin())
        ->post('/admin/users', userPayload())
        ->assertSessionHasErrors([
            'email' => 'Alamat emel ini telah digunakan, termasuk oleh pengguna yang telah dinyahaktifkan.',
        ]);

    expect(User::withTrashed()->where('email', 'ahmad@example.com')->count())->toBe(1);
});

test('creating a user with the email of a soft deleted user is rejected', function () {
    User::factory()->create(['email' => 'ahmad@example.com'])->delete();

    $this->actingAs(userAdmin())
        ->post('/admin/users', userPayload())
        ->assertSessionHasErrors('email');

    expect(User::withTrashed()->where('email', 'ahmad@example.com')->count())->toBe(1);
});

test('creating a user requires a name, email and password', function () {
    $this->actingAs(userAdmin())
        ->post('/admin/users', [])
        ->assertSessionHasErrors([
            'name' => 'Sila masukkan nama.',
            'email' => 'Sila masukkan alamat emel.',
            'password' => 'Sila masukkan kata laluan.',
        ]);
});

test('creating a user rejects invalid input', function (array $overrides, string $field, string $message) {
    $this->actingAs(userAdmin())
        ->post('/admin/users', userPayload($overrides))
        ->assertSessionHasErrors([$field => $message]);

    expect(User::where('email', 'ahmad@example.com')->exists())->toBeFalse();
})->with([
    'unconfirmed password' => [['password_confirmation' => 'lain-daripada-asal'], 'password', 'Pengesahan kata laluan tidak sepadan.'],
    'short password' => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'password', 'Kata laluan mestilah sekurang-kurangnya 8 aksara.'],
    'unknown role' => [['role' => 'superadmin'], 'role', 'Role yang dipilih tidak sah.'],
]);

test('an admin can view a user with their complaint count and five latest complaints', function () {
    $user = User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.com']);
    $category = Category::factory()->create(['name' => 'Lampu Jalan']);

    foreach (range(1, 6) as $number) {
        Complaint::factory()->for($user)->for($category)->create([
            'title' => "Aduan nombor {$number}",
            'created_at' => now()->subDays(7 - $number),
        ]);
    }
    Complaint::factory()->create(['title' => 'Aduan pengguna lain']);

    $this->actingAs(userAdmin())
        ->get("/admin/users/{$user->uuid}")
        ->assertOk()
        ->assertViewIs('admin.users.show')
        ->assertSeeText(['Siti Aminah', 'siti@example.com', 'Lampu Jalan'])
        ->assertViewHas('user', fn (User $viewed) => $viewed->complaints_count === 6)
        ->assertViewHas('latestComplaints', fn ($complaints) => $complaints->pluck('title')->all() === [
            'Aduan nombor 6', 'Aduan nombor 5', 'Aduan nombor 4', 'Aduan nombor 3', 'Aduan nombor 2',
        ]);
});

test('an admin can view a soft deleted user', function () {
    $user = User::factory()->create(['name' => 'Bekas Pengguna']);
    $user->delete();

    $this->actingAs(userAdmin())
        ->get("/admin/users/{$user->uuid}")
        ->assertOk()
        ->assertSeeText(['Bekas Pengguna', 'Dinyahaktifkan', 'Pulihkan']);
});

test('the user pages never expose the password hash or remember token', function (string $uri) {
    $user = User::factory()->create();

    $this->actingAs(userAdmin())
        ->get(str_replace('{id}', $user->uuid, $uri))
        ->assertOk()
        ->assertDontSee($user->password)
        ->assertDontSee($user->remember_token);
})->with([
    'index' => ['/admin/users'],
    'show' => ['/admin/users/{id}'],
    'edit' => ['/admin/users/{id}/edit'],
]);

test('the user list escapes html in a user name', function () {
    User::factory()->create(['name' => '<script>alert("xss")</script>']);

    $this->actingAs(userAdmin())
        ->get('/admin/users')
        ->assertDontSee('<script>alert("xss")</script>', false);
});

test('an admin can view the edit form with the current values', function () {
    $user = User::factory()->create(['email' => 'siti@example.com']);

    $this->actingAs(userAdmin())
        ->get("/admin/users/{$user->uuid}/edit")
        ->assertOk()
        ->assertViewIs('admin.users.edit')
        ->assertSee('value="siti@example.com"', false);
});

test('an admin can update the name, email and role of a user without changing the password', function () {
    $user = User::factory()->create();
    $passwordBeforeUpdate = $user->password;

    $this->actingAs(userAdmin())
        ->put("/admin/users/{$user->uuid}", ['name' => 'Nama Baharu', 'email' => 'baharu@example.com', 'role' => 'admin'])
        ->assertRedirect("/admin/users/{$user->uuid}")
        ->assertSessionHas('success', 'Pengguna berjaya dikemaskini.');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Nama Baharu',
        'email' => 'baharu@example.com',
        'role' => 'admin',
        'password' => $passwordBeforeUpdate,
    ]);
});

test('a password submitted to the update route is ignored', function () {
    $user = User::factory()->create();

    $this->actingAs(userAdmin())
        ->put("/admin/users/{$user->uuid}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'user',
            'password' => 'cuba-tukar-123',
            'password_confirmation' => 'cuba-tukar-123',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('a user can be updated while keeping their own email', function () {
    $user = User::factory()->create(['email' => 'siti@example.com']);

    $this->actingAs(userAdmin())
        ->put("/admin/users/{$user->uuid}", ['name' => 'Nama Baharu', 'email' => 'siti@example.com', 'role' => 'user'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nama Baharu']);
});

test('a user cannot be updated to the email of another user', function () {
    User::factory()->create(['email' => 'lain@example.com']);
    $user = User::factory()->create(['email' => 'siti@example.com']);

    $this->actingAs(userAdmin())
        ->put("/admin/users/{$user->uuid}", ['name' => $user->name, 'email' => 'lain@example.com', 'role' => 'user'])
        ->assertSessionHasErrors('email');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'siti@example.com']);
});

test('the last active admin cannot be demoted to a regular user', function () {
    $admin = userAdmin();
    userAdmin()->delete();

    $this->actingAs($admin)
        ->put("/admin/users/{$admin->uuid}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'user'])
        ->assertSessionHasErrors(['role' => 'Role admin aktif terakhir tidak boleh ditukar.']);

    $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
});

test('an admin can be demoted while another active admin remains', function () {
    $admin = userAdmin();
    $otherAdmin = userAdmin();

    $this->actingAs($admin)
        ->put("/admin/users/{$otherAdmin->uuid}", ['name' => $otherAdmin->name, 'email' => $otherAdmin->email, 'role' => 'user'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['id' => $otherAdmin->id, 'role' => 'user']);
});

test('an admin can reset the password of a user', function () {
    $user = User::factory()->create();

    $this->actingAs(userAdmin())
        ->put("/admin/users/{$user->uuid}/password", [
            'password' => 'kata-laluan-baharu',
            'password_confirmation' => 'kata-laluan-baharu',
        ])
        ->assertRedirect("/admin/users/{$user->uuid}")
        ->assertSessionHas('success', 'Kata laluan berjaya ditetapkan semula.');

    $storedPassword = $user->refresh()->password;

    expect($storedPassword)->not->toBe('kata-laluan-baharu')
        ->and(Hash::check('kata-laluan-baharu', $storedPassword))->toBeTrue();
});

test('a user can log in with the password set by a reset', function () {
    $admin = userAdmin();

    $this->actingAs(userAdmin())->put("/admin/users/{$admin->uuid}/password", [
        'password' => 'kata-laluan-baharu',
        'password_confirmation' => 'kata-laluan-baharu',
    ]);
    Auth::logout();

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'kata-laluan-baharu'])
        ->assertRedirect('/admin/dashboard');
    $this->assertAuthenticatedAs($admin);
});

test('resetting a password rejects invalid input', function (array $payload, string $message) {
    $user = User::factory()->create();

    $this->actingAs(userAdmin())
        ->put("/admin/users/{$user->uuid}/password", $payload)
        ->assertSessionHasErrors(['password' => $message]);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
})->with([
    'missing password' => [[], 'Sila masukkan kata laluan baharu.'],
    'unconfirmed password' => [['password' => 'kata-laluan-baharu', 'password_confirmation' => 'tidak-sepadan'], 'Pengesahan kata laluan tidak sepadan.'],
    'short password' => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'Kata laluan mestilah sekurang-kurangnya 8 aksara.'],
]);

test('resetting a password replaces the remember token and removes the stored sessions of the user', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    $rememberTokenBeforeReset = $user->remember_token;
    DB::table('sessions')->insert(['id' => 'sesi-pengguna', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    $this->actingAs(userAdmin())->put("/admin/users/{$user->uuid}/password", [
        'password' => 'kata-laluan-baharu',
        'password_confirmation' => 'kata-laluan-baharu',
    ]);

    $this->assertDatabaseMissing('sessions', ['id' => 'sesi-pengguna']);
    expect($user->refresh()->remember_token)->not->toBe($rememberTokenBeforeReset);
});

test('an admin can soft delete a user', function () {
    $user = User::factory()->create();

    $this->actingAs(userAdmin())
        ->delete("/admin/users/{$user->uuid}")
        ->assertRedirect('/admin/users')
        ->assertSessionHas('success', 'Pengguna berjaya dinyahaktifkan.');

    $this->assertSoftDeleted($user);
});

test('soft deleting a user replaces the remember token and removes their stored sessions', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    $rememberTokenBeforeDelete = $user->remember_token;
    DB::table('sessions')->insert(['id' => 'sesi-pengguna', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    $this->actingAs(userAdmin())->delete("/admin/users/{$user->uuid}");

    $this->assertDatabaseMissing('sessions', ['id' => 'sesi-pengguna']);
    expect(User::withTrashed()->find($user->id)->remember_token)->not->toBe($rememberTokenBeforeDelete);
});

test('an admin cannot delete their own account', function () {
    $admin = userAdmin();
    userAdmin();

    $this->actingAs($admin)
        ->from('/admin/users')
        ->delete("/admin/users/{$admin->uuid}")
        ->assertRedirect('/admin/users')
        ->assertSessionHas('error', 'Anda tidak boleh memadam akaun sendiri.');

    $this->assertNotSoftDeleted($admin);
});

test('the last active admin cannot be deleted', function () {
    $admin = userAdmin();
    userAdmin()->delete();

    $this->actingAs($admin)
        ->from('/admin/users')
        ->delete("/admin/users/{$admin->uuid}")
        ->assertRedirect('/admin/users')
        ->assertSessionHas('error', 'Admin aktif terakhir tidak boleh dinyahaktifkan.');

    $this->assertNotSoftDeleted($admin);
});

test('an admin can delete another admin while an active admin remains', function () {
    $otherAdmin = userAdmin();

    $this->actingAs(userAdmin())
        ->delete("/admin/users/{$otherAdmin->uuid}")
        ->assertSessionHas('success');

    $this->assertSoftDeleted($otherAdmin);
});

test('an admin can restore a soft deleted user', function () {
    $user = User::factory()->create();
    $user->delete();

    $this->actingAs(userAdmin())
        ->patch("/admin/users/{$user->uuid}/restore")
        ->assertRedirect("/admin/users/{$user->uuid}")
        ->assertSessionHas('success', 'Pengguna berjaya dipulihkan.');

    $this->assertNotSoftDeleted($user);
});

test('restoring a user who is not soft deleted returns 404', function () {
    $user = User::factory()->create();

    $this->actingAs(userAdmin())
        ->patch("/admin/users/{$user->uuid}/restore")
        ->assertNotFound();
});

test('editing, updating, resetting the password of or deleting a soft deleted user returns 404', function () {
    $user = User::factory()->create();
    $user->delete();
    $admin = userAdmin();

    $this->actingAs($admin)->get("/admin/users/{$user->uuid}/edit")->assertNotFound();
    $this->actingAs($admin)->put("/admin/users/{$user->uuid}", userPayload())->assertNotFound();
    $this->actingAs($admin)->put("/admin/users/{$user->uuid}/password", userPayload())->assertNotFound();
    $this->actingAs($admin)->delete("/admin/users/{$user->uuid}")->assertNotFound();
});

test('a soft deleted user cannot log in', function () {
    $admin = userAdmin();
    $admin->delete();

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Emel atau kata laluan tidak sah.']);

    $this->assertGuest();
});

test('a signed in admin loses access as soon as their account is soft deleted', function () {
    $admin = userAdmin();
    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);
    $this->get('/admin/dashboard')->assertOk();

    $admin->delete();
    Auth::forgetGuards();

    $this->get('/admin/dashboard')->assertRedirect('/admin/login');
});

test('the complaints of a user remain after the user is soft deleted', function () {
    $user = User::factory()->create(['name' => 'Siti Aminah']);
    $complaint = Complaint::factory()->for($user)->create(['title' => 'Lampu jalan tidak menyala']);
    $admin = userAdmin();

    $this->actingAs($admin)->delete("/admin/users/{$user->uuid}");

    $this->assertSoftDeleted($user);
    $this->assertNotSoftDeleted($complaint);
    $this->actingAs($admin)
        ->get('/admin/complaints')
        ->assertSeeTextInOrder(['Lampu jalan tidak menyala', 'Siti Aminah']);
});

test('a guest is redirected to the login page from every user route', function (string $method, string $uri) {
    $user = User::factory()->create();

    $this->{$method}(str_replace('{id}', $user->uuid, $uri))
        ->assertRedirect('/admin/login');

    $this->assertNotSoftDeleted($user);
})->with('user routes');

test('a regular user receives 403 from every user route', function (string $method, string $uri) {
    $target = User::factory()->create(['name' => 'Nama Asal']);
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)
        ->{$method}(str_replace('{id}', $target->uuid, $uri), userPayload(['name' => 'Diubah', 'role' => 'admin']))
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Nama Asal', 'role' => 'user', 'deleted_at' => null]);
    expect(Hash::check('password', $target->refresh()->password))->toBeTrue();
    $this->assertDatabaseCount('users', 2);
})->with('user routes');

dataset('user routes', [
    'index' => ['get', '/admin/users'],
    'create' => ['get', '/admin/users/create'],
    'store' => ['post', '/admin/users'],
    'show' => ['get', '/admin/users/{id}'],
    'edit' => ['get', '/admin/users/{id}/edit'],
    'update' => ['put', '/admin/users/{id}'],
    'reset password' => ['put', '/admin/users/{id}/password'],
    'destroy' => ['delete', '/admin/users/{id}'],
    'restore' => ['patch', '/admin/users/{id}/restore'],
]);
