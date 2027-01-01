<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin   = User::factory()->admin()->create();
    $this->user    = User::factory()->user()->create();
    $this->auditor = User::factory()->auditor()->create();
    AuditLog::truncate();
});

test('guest is redirected to login', function () {
    $this->get('/logs')->assertRedirect('/login');
});

test('admin can list logs', function () {
    AuditLog::factory()->count(3)->create(['user_id' => $this->admin->id]);
    $this->actingAs($this->admin)->get('/logs')->assertStatus(200);
});

test('user can list logs', function () {
    $this->actingAs($this->user)->get('/logs')->assertStatus(200);
});

test('auditor cannot list logs', function () {
    $this->actingAs($this->auditor)->get('/logs')->assertStatus(403);
});

test('admin can view a log', function () {
    $log = AuditLog::factory()->create(['user_id' => $this->admin->id]);
    $this->actingAs($this->admin)->get("/logs/show/{$log->id}")->assertStatus(200);
});

test('auditor cannot view a log', function () {
    $log = AuditLog::factory()->create(['user_id' => $this->admin->id]);
    $this->actingAs($this->auditor)->get("/logs/show/{$log->id}")->assertStatus(403);
});

test('admin can view control history', function () {
    // history uses 'bob' alias for Control and requires at least one log entry
    $log = AuditLog::factory()->create([
        'user_id' => $this->admin->id,
        'subject_type' => \App\Models\Control::class,
        'subject_id' => 999,
    ]);

    $this->actingAs($this->admin)
        ->get('/logs/history/bob/999')
        ->assertStatus(200);
});

test('history returns 404 when no logs exist for subject', function () {
    $this->actingAs($this->admin)
        ->get('/logs/history/bob/99999')
        ->assertStatus(404);
});

test('user changes are logged without the password hash', function () {
    $this->admin->password = bcrypt('new-password');
    $this->admin->save();

    $log = AuditLog::where('subject_type', User::class)->where('subject_id', $this->admin->id)->sole();
    $record = json_decode($log->getRawOriginal('properties'));
    $record = json_decode($record, true);

    expect($record)->toHaveKey('login', $this->admin->login)
        ->not->toHaveKey('password')
        ->not->toHaveKey('remember_token');
});

test('user cannot read a password hash in the logs', function () {
    $this->actingAs($this->admin);
    $this->admin->password = bcrypt('new-password');
    $this->admin->save();
    $log = AuditLog::where('subject_id', $this->admin->id)->sole();

    $this->actingAs($this->user);
    foreach (["/logs/show/{$log->id}", "/logs/history/user/{$this->admin->id}"] as $url) {
        $this->get($url)
            ->assertStatus(200)
            ->assertSee($this->admin->login)
            ->assertDontSee('$2y$');
    }
});

test('migration removes the credentials already logged', function () {
    $record = ['id' => 7, 'login' => 'zoé', 'password' => bcrypt('secret'), 'remember_token' => 'token', 'role' => 1];
    $clean = ['id' => 7, 'login' => 'zoé', 'role' => 1];
    $insert = fn (string $type, string $properties) => DB::table('audit_logs')->insertGetId([
        'description' => 'updated',
        'subject_type' => $type,
        'subject_id' => 7,
        'user_id' => $this->admin->id,
        'properties' => $properties,
    ]);
    $read = fn (int $id) => DB::table('audit_logs')->where('id', $id)->value('properties');

    $nested = $insert(User::class, json_encode(json_encode($record)));
    $plain = $insert(User::class, json_encode($record));
    $broken = $insert(User::class, substr(json_encode(json_encode($record)), 0, 80));
    $otherProperties = json_encode(json_encode(['id' => 7, 'name' => 'password policy']));
    $other = $insert(\App\Models\Control::class, $otherProperties);

    $migration = require database_path('migrations/2027_01_01_000001_clean_user_audit_logs.php');
    $migration->up();

    expect($read($nested))->toBe(json_encode(json_encode($clean)))
        ->and($read($plain))->toBe(json_encode($clean))
        ->and($read($broken))->toBe('"{}"')
        ->and($read($other))->toBe($otherProperties);
});
