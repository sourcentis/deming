<?php

uses()->group('api');

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->apiUser = User::factory()->apiUser()->create();
    Passport::actingAs($this->apiUser);
});

test('index returns all users', function () {
    User::factory()->count(3)->create();

    $response = $this->getJson('/api/users');

    // 3 created + 1 apiUser
    $response->assertStatus(200)
        ->assertJsonCount(4);
});

test('index is forbidden for non-api users', function () {
    Passport::actingAs(User::factory()->admin()->create());

    $response = $this->getJson('/api/users');

    $response->assertStatus(403);
});

test('store creates a user', function () {
    $data = [
        'login' => 'jdoe',
        'name' => 'John Doe',
        'title' => 'Security Analyst',
        'email' => 'jdoe@example.com',
        'password' => bcrypt('password'),
        'role' => User::ROLE_AUDITOR,
    ];

    $response = $this->postJson('/api/users', $data);

    $response->assertStatus(201)
        ->assertJsonFragment(['login' => 'jdoe']);

    $this->assertDatabaseHas('users', ['login' => 'jdoe']);
});

test('show returns a single user', function () {
    $user = User::factory()->create();

    $response = $this->getJson("/api/users/{$user->id}");

    $response->assertStatus(200)
        ->assertJsonFragment(['id' => $user->id]);
});

test('update modifies a user', function () {
    $user = User::factory()->create();

    $response = $this->putJson("/api/users/{$user->id}", [
        'name' => 'Updated Name',
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Name']);
});

test('destroy deletes a user', function () {
    $user = User::factory()->create();

    $response = $this->deleteJson("/api/users/{$user->id}");

    $response->assertStatus(200);
    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('show returns 404 for nonexistent user', function () {
    $response = $this->getJson('/api/users/9999');

    $response->assertStatus(404);
});

test('responses never contain the password hash', function () {
    $user = User::factory()->create();

    $this->getJson('/api/users')->assertStatus(200)->assertJsonMissingPath('0.password');
    $this->getJson("/api/users/{$user->id}")->assertStatus(200)->assertJsonMissingPath('password');
    $this->postJson('/api/users', [
        'login' => 'hidden',
        'name' => 'Hidden',
        'title' => 'Tester',
        'email' => 'hidden@example.com',
        'password' => bcrypt('password'),
        'role' => 2,
        'language' => 'en',
    ])->assertStatus(201)->assertJsonMissingPath('password');
});

test('store and update hash a cleartext password', function () {
    $this->postJson('/api/users', [
        'login' => 'clear',
        'name' => 'Clear',
        'title' => 'Tester',
        'email' => 'clear@example.com',
        'password' => 'first-secret',
        'role' => User::ROLE_USER,
    ])->assertStatus(201);

    $user = User::where('login', 'clear')->sole();
    expect(Hash::isHashed($user->password))->toBeTrue()
        ->and(Hash::check('first-secret', $user->password))->toBeTrue();

    $this->putJson("/api/users/{$user->id}", ['password' => 'second-secret'])->assertStatus(200);

    $user->refresh();
    expect(Hash::isHashed($user->password))->toBeTrue()
        ->and(Hash::check('second-secret', $user->password))->toBeTrue();
});

test('store and update keep a password that is already hashed', function () {
    $first = bcrypt('first-secret');
    $second = bcrypt('second-secret');

    $this->postJson('/api/users', [
        'login' => 'hashed',
        'name' => 'Hashed',
        'title' => 'Tester',
        'email' => 'hashed@example.com',
        'password' => $first,
        'role' => User::ROLE_USER,
    ])->assertStatus(201);

    $user = User::where('login', 'hashed')->sole();
    expect($user->password)->toBe($first);

    $this->putJson("/api/users/{$user->id}", ['password' => $second])->assertStatus(200);
    expect($user->refresh()->password)->toBe($second);
});

test('migration hashes the cleartext passwords only', function () {
    $clear = User::factory()->create(['password' => 'clear-secret']);
    $hashed = User::factory()->create();
    $before = $hashed->password;
    AuditLog::truncate();

    $migration = require database_path('migrations/2027_01_01_000002_hash_cleartext_user_passwords.php');
    $migration->up();
    $after = $clear->refresh()->password;
    $migration->up();

    expect(Hash::isHashed($after))->toBeTrue()
        ->and(Hash::check('clear-secret', $after))->toBeTrue()
        ->and($clear->refresh()->password)->toBe($after)
        ->and(DB::table('users')->where('id', $hashed->id)->value('password'))->toBe($before)
        ->and(AuditLog::count())->toBe(0);
});

test('bcrypt hashes written by other languages are kept', function (string $prefix) {
    $hash = $prefix . substr(bcrypt('secret'), 4);
    $user = User::factory()->create();

    $this->putJson("/api/users/{$user->id}", ['password' => $hash])->assertStatus(200);
    expect($user->refresh()->password)->toBe($hash);

    (require database_path('migrations/2027_01_01_000002_hash_cleartext_user_passwords.php'))->up();
    expect($user->refresh()->password)->toBe($hash)
        ->and(Auth::guard('web')->validate(['login' => $user->login, 'password' => 'secret']))->toBeTrue();
})->with(['$2a$', '$2b$']);
