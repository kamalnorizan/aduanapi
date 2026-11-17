<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a guest can view the admin login page', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertViewIs('admin.auth.login');
});

test('an admin can log in and is redirected to the dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect('/admin/dashboard');

    $this->assertAuthenticatedAs($admin);
});

test('logging in regenerates the session id', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->startSession();
    $sessionIdBeforeLogin = session()->getId();

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);

    expect(session()->getId())->not->toBe($sessionIdBeforeLogin);
});

test('a wrong password is rejected', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->from('/admin/login')
        ->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password'])
        ->assertRedirect('/admin/login')
        ->assertSessionHasErrors(['email' => 'Emel atau kata laluan tidak sah.']);

    $this->assertGuest();
});

test('an unknown email is rejected with the same message as a wrong password', function () {
    $this->post('/admin/login', ['email' => 'nobody@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Emel atau kata laluan tidak sah.']);

    $this->assertGuest();
});

test('the email and password are required', function () {
    $this->post('/admin/login', [])
        ->assertSessionHasErrors([
            'email' => 'Sila masukkan alamat emel.',
            'password' => 'Sila masukkan kata laluan.',
        ]);
});

test('a regular user who logs in receives 403 and is not left signed in', function () {
    $user = User::factory()->create(['role' => 'user']);

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
        ->assertForbidden();

    $this->assertGuest();
});

test('an authenticated regular user receives 403 on the dashboard', function () {
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($user)
        ->get('/admin/dashboard')
        ->assertForbidden();
});

test('a guest is redirected from the dashboard to the login page', function () {
    $this->get('/admin/dashboard')
        ->assertRedirect('/admin/login');
});

test('an admin can view the dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertViewIs('admin.dashboard')
        ->assertSeeText($admin->name);
});

test('an authenticated admin is redirected from the login page to the dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/login')
        ->assertRedirect('/admin/dashboard');
});

test('an admin can log out and the session and csrf token are replaced', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->startSession();
    $sessionIdBeforeLogout = session()->getId();
    $csrfTokenBeforeLogout = csrf_token();

    $this->post('/admin/logout')
        ->assertRedirect('/admin/login');

    $this->assertGuest();
    expect(session()->getId())->not->toBe($sessionIdBeforeLogout);
    expect(csrf_token())->not->toBe($csrfTokenBeforeLogout);
});

test('logout is not available through a get request', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/logout')
        ->assertMethodNotAllowed();

    $this->assertAuthenticatedAs($admin);
});

test('login is locked after five failed attempts even with the correct password', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password']);
    }

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(session('errors')->first('email'))->toStartWith('Terlalu banyak cubaan log masuk.');
});
