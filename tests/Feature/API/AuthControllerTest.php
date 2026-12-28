<?php

uses()->group('api');

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;

beforeEach(function () {
    Artisan::call('passport:install', ['--no-interaction' => true]);
});

test('login with valid credentials returns token', function () {
    $user = User::factory()->apiUser()->create([
        'password' => bcrypt('secret123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'secret123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['token']);
});

test('the token returned by login opens the API', function () {
    // Passport refuses a user whose id is the one of the OAuth client: here, the first user
    User::factory()->admin()->create();
    $user = User::factory()->apiUser()->create([
        'password' => bcrypt('secret123'),
    ]);

    $token = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'secret123',
    ])->json('token');

    // Forget the session opened by the login: only the token must authenticate
    $this->app['auth']->forgetGuards();
    $this->flushSession();

    $this->withToken($token)->getJson('/api/domains')->assertOk();
});

test('login with invalid credentials returns 401', function () {
    $user = User::factory()->create([
        'password' => bcrypt('secret123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'wrongpassword',
    ]);

    $response->assertStatus(401)
        ->assertJson(['message' => 'Unauthorised.']);
});

test('logout revokes tokens', function () {
    $user = User::factory()->apiUser()->create();
    Passport::actingAs($user);

    $response = $this->postJson('/api/logout');

    $response->assertStatus(200)
        ->assertJson(['message' => 'Successfully logged out']);
});

test('accessing protected route without auth returns 401', function () {
    $response = $this->getJson('/api/domains');

    $response->assertStatus(401);
});

test('a disabled account cannot get a token', function () {
    User::factory()->create([
        'email' => 'disabled@acme.example',
        'password' => bcrypt('password'),
        'role' => User::ROLE_DISABLED,
    ]);

    $this->postJson('/api/login', ['email' => 'disabled@acme.example', 'password' => 'password'])
        ->assertStatus(401);
});
