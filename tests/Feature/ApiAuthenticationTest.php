<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * @return array<string, string>
 */
function registrationPayload(array $overrides = []): array
{
    return [
        'name' => 'Ahmad Faiz',
        'email' => 'ahmad@example.com',
        'password' => 'rahsia-baharu-123',
        'password_confirmation' => 'rahsia-baharu-123',
        'device_name' => 'Pixel 9',
        ...$overrides,
    ];
}

test('a visitor can register and receives a token', function () {
    $response = $this->postJson('/api/v1/register', registrationPayload());

    $user = User::where('email', 'ahmad@example.com')->sole();

    $response->assertCreated()
        ->assertJsonPath('data.uuid', $user->uuid)
        ->assertJsonPath('data.name', 'Ahmad Faiz')
        ->assertJsonPath('data.email', 'ahmad@example.com')
        ->assertJsonPath('data.role', 'user')
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonStructure(['token']);
    expect(Hash::check('rahsia-baharu-123', $user->password))->toBeTrue()
        ->and($user->tokens()->sole()->name)->toBe('Pixel 9');
});

test('a role submitted during registration is ignored', function () {
    $this->postJson('/api/v1/register', registrationPayload(['role' => 'admin']))
        ->assertCreated()
        ->assertJsonPath('data.role', 'user');

    expect(User::where('email', 'ahmad@example.com')->sole()->role)->toBe('user');
});

test('the user payload never exposes the primary key, password or remember token', function () {
    $this->postJson('/api/v1/register', registrationPayload())
        ->assertCreated()
        ->assertJsonMissingPath('data.id')
        ->assertJsonMissingPath('data.password')
        ->assertJsonMissingPath('data.remember_token');
});

test('registration rejects invalid input', function (array $overrides, string $field, string $message) {
    User::factory()->create(['email' => 'sedia-ada@example.com']);

    $this->postJson('/api/v1/register', registrationPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);

    expect(User::where('email', 'ahmad@example.com')->exists())->toBeFalse();
})->with([
    'missing name' => [['name' => ''], 'name', 'Sila masukkan nama.'],
    'invalid email' => [['email' => 'bukan-emel'], 'email', 'Format alamat emel tidak sah.'],
    'duplicate email' => [['email' => 'sedia-ada@example.com'], 'email', 'Alamat emel ini telah digunakan.'],
    'unconfirmed password' => [['password_confirmation' => 'tidak-sepadan'], 'password', 'Pengesahan kata laluan tidak sepadan.'],
    'short password' => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'password', 'Kata laluan mestilah sekurang-kurangnya 8 aksara.'],
]);

test('registration rejects the email of a soft deleted user', function () {
    User::factory()->create(['email' => 'ahmad@example.com'])->delete();

    $this->postJson('/api/v1/register', registrationPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('a user or an admin can log in and receives a token', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $response = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('data.uuid', $user->uuid)
        ->assertJsonPath('data.role', $role);

    $this->withToken($response->json('token'))
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);
})->with(['user', 'admin']);

test('login rejects wrong credentials with 422', function (string $email, string $password) {
    User::factory()->create(['email' => 'siti@example.com']);

    $this->postJson('/api/v1/login', ['email' => $email, 'password' => $password])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'Emel atau kata laluan tidak sah.'])
        ->assertJsonMissingPath('token');
})->with([
    'wrong password' => ['siti@example.com', 'salah-kata-laluan'],
    'unknown email' => ['tiada@example.com', 'password'],
]);

test('login requires an email and a password', function () {
    $this->postJson('/api/v1/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email' => 'Sila masukkan alamat emel.',
            'password' => 'Sila masukkan kata laluan.',
        ]);
});

test('a soft deleted user cannot log in through the api', function () {
    $user = User::factory()->create();
    $user->delete();

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('login returns 429 after five attempts for the same email within a minute', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'salah'])->assertUnprocessable();
    }

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
        ->assertTooManyRequests();
});

test('a request without a token returns 401 as json', function (string $method, string $uri) {
    $this->{$method}($uri)
        ->assertUnauthorized()
        ->assertJsonStructure(['message']);
})->with([
    'me' => ['get', '/api/v1/me'],
    'logout' => ['post', '/api/v1/logout'],
    'categories' => ['get', '/api/v1/categories'],
    'complaints' => ['get', '/api/v1/complaints'],
]);

test('logout revokes only the token that was used', function () {
    $user = User::factory()->create();
    $currentToken = $user->createToken('telefon')->plainTextToken;
    $user->createToken('tablet');

    $this->withToken($currentToken)->postJson('/api/v1/logout')->assertNoContent();

    expect($user->tokens()->pluck('name')->all())->toBe(['tablet']);
    Auth::forgetGuards();
    $this->withToken($currentToken)->getJson('/api/v1/me')->assertUnauthorized();
});

test('a token stops working as soon as its user is soft deleted', function () {
    $user = User::factory()->create();
    $token = $user->createToken('telefon')->plainTextToken;
    $this->withToken($token)->getJson('/api/v1/me')->assertOk();

    $user->delete();
    Auth::forgetGuards();

    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

test('deactivating a user or resetting their password in the admin panel revokes their tokens', function (string $method, string $uri) {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();
    $user->createToken('telefon');

    $this->actingAs($admin)->{$method}(str_replace('{user}', $user->uuid, $uri), [
        'password' => 'kata-laluan-baharu',
        'password_confirmation' => 'kata-laluan-baharu',
    ])->assertSessionHas('success');

    $this->assertDatabaseCount('personal_access_tokens', 0);
})->with([
    'deactivate' => ['delete', '/admin/users/{user}'],
    'reset password' => ['put', '/admin/users/{user}/password'],
]);

test('the profile endpoint returns the authenticated user', function () {
    $user = User::factory()->create(['name' => 'Siti Aminah'])->refresh();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertExactJson(['data' => [
            'uuid' => $user->uuid,
            'name' => 'Siti Aminah',
            'email' => $user->email,
            'role' => 'user',
            'created_at' => $user->created_at->toIso8601String(),
        ]]);
});
