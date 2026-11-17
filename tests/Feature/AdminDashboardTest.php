<?php

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the dashboard shows statistics counted from the database', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $complainant = User::factory()->create();
    $category = Category::factory()->create();
    Category::factory()->create();
    $complaints = Complaint::factory()->for($complainant)->for($category);
    $complaints->count(3)->create();
    $complaints->count(2)->create(['status' => 'in_progress']);
    $complaints->create(['status' => 'resolved']);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertViewHas('statistics', [
            'users' => 2,
            'categories' => 2,
            'complaints' => 6,
            'newComplaints' => 3,
            'inProgressComplaints' => 2,
            'resolvedComplaints' => 1,
        ]);
});

test('the dashboard does not count soft deleted complaints', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Complaint::factory()->create()->delete();

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertViewHas('statistics', fn (array $statistics) => $statistics['complaints'] === 0
            && $statistics['newComplaints'] === 0);
});

test('the dashboard lists only the ten latest complaints, newest first', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $complainant = User::factory()->create();
    $category = Category::factory()->create();

    foreach (range(1, 11) as $number) {
        Complaint::factory()->for($complainant)->for($category)->create([
            'title' => "Aduan nombor {$number}",
            'created_at' => now()->subDays(12 - $number),
        ]);
    }

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertViewHas('latestComplaints', fn ($latestComplaints) => $latestComplaints->pluck('title')->all() === [
            'Aduan nombor 11', 'Aduan nombor 10', 'Aduan nombor 9', 'Aduan nombor 8', 'Aduan nombor 7',
            'Aduan nombor 6', 'Aduan nombor 5', 'Aduan nombor 4', 'Aduan nombor 3', 'Aduan nombor 2',
        ]);
});

test('the dashboard shows the complainant, category and status of a complaint', function (string $status, string $statusLabel) {
    $admin = User::factory()->create(['role' => 'admin']);
    $complainant = User::factory()->create(['name' => 'Siti Aminah']);
    $category = Category::factory()->create(['name' => 'Lampu Jalan']);
    Complaint::factory()->for($complainant)->for($category)->create([
        'title' => 'Lampu jalan tidak menyala',
        'status' => $status,
    ]);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertSeeTextInOrder(['Lampu jalan tidak menyala', 'Siti Aminah', 'Lampu Jalan', $statusLabel]);
})->with([
    'new' => ['new', 'Baharu'],
    'in progress' => ['in_progress', 'Dalam Proses'],
    'resolved' => ['resolved', 'Selesai'],
]);

test('the dashboard eager loads the complainant and category of each complaint', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Complaint::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertViewHas('latestComplaints', fn ($latestComplaints) => $latestComplaints->every(
            fn (Complaint $complaint) => $complaint->relationLoaded('user') && $complaint->relationLoaded('category')
        ));
});

test('the dashboard still names a complainant whose account was soft deleted', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $complainant = User::factory()->create(['name' => 'Bekas Pengguna']);
    Complaint::factory()->for($complainant)->create();
    $complainant->delete();

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertSeeText('Bekas Pengguna');
});

test('the dashboard shows an empty state when there are no complaints', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSeeText('Belum ada aduan');
});

test('the dashboard escapes html in a complaint title', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Complaint::factory()->create(['title' => '<script>alert("xss")</script>']);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertSee('<script>alert("xss")</script>');
});

test('the sidebar lists the admin menu and a logout form', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertSeeTextInOrder(['Dashboard', 'Pengguna', 'Kategori Aduan', 'Pengurusan Aduan', 'Logout'])
        ->assertSee('action="'.route('admin.logout').'"', false);
});
