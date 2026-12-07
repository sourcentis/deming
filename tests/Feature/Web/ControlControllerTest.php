<?php

use App\Models\Control;
use App\Models\Measure;
use App\Models\User;

beforeEach(function () {
    $this->admin   = User::factory()->admin()->create();
    $this->user    = User::factory()->user()->create();
    $this->auditor = User::factory()->auditor()->create();
});

test('guest is redirected to login', function () {
    $this->get('/bob/index')->assertRedirect('/login');
});

test('admin can list controls', function () {
    Measure::factory()->count(3)->create();
    $this->actingAs($this->admin)->get('/bob/index')->assertStatus(200);
});

test('auditor can list controls', function () {
    $this->actingAs($this->auditor)->get('/bob/index')->assertStatus(200);
});

test('api user cannot list controls', function () {
    $this->actingAs(User::factory()->apiUser()->create())
        ->get('/bob/index')
        ->assertStatus(403);
});

test('admin can access create form', function () {
    $this->actingAs($this->admin)->get('/bob/create')->assertStatus(200);
});

test('auditor cannot access create form', function () {
    $this->actingAs($this->auditor)->get('/bob/create')->assertStatus(403);
});

test('admin can create a control', function () {
    $control = Control::factory()->create();

    $this->actingAs($this->admin)
        ->post('/bob/store', [
            'name' => 'Quarterly Access Review',
            'objective' => 'Review access rights each quarter',
            'periodicity' => 3,
            'plan_date' => '2026-06-01',
            'controls' => [$control->id],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('measures', ['name' => 'Quarterly Access Review']);
});

test('auditor cannot create a control', function () {
    $this->actingAs($this->auditor)
        ->post('/bob/store', [
            'name' => 'Test Control',
            'plan_date' => '2026-06-01',
        ])
        ->assertStatus(403);
});

test('admin can view a control', function () {
    $measure = Measure::factory()->create();
    $measure->users()->attach($this->admin->id);
    $this->actingAs($this->admin)->get("/bob/show/{$measure->id}")->assertStatus(200);
});

test('auditor can view a control', function () {
    $measure = Measure::factory()->create();
    $this->actingAs($this->auditor)->get("/bob/show/{$measure->id}")->assertStatus(200);
});

test('admin can edit a control', function () {
    $measure = Measure::factory()->create();
    $this->actingAs($this->admin)->get("/bob/edit/{$measure->id}")->assertStatus(200);
});

test('non-admin cannot edit a control', function () {
    $measure = Measure::factory()->create();
    $this->actingAs($this->user)->get("/bob/edit/{$measure->id}")->assertStatus(403);
});

test('admin can delete a control', function () {
    $measure = Measure::factory()->create();
    $this->actingAs($this->admin)->get("/bob/delete/{$measure->id}")->assertRedirect();
    $this->assertDatabaseMissing('measures', ['id' => $measure->id]);
});

test('non-admin cannot delete a control', function () {
    $measure = Measure::factory()->create();
    $this->actingAs($this->user)->get("/bob/delete/{$measure->id}")->assertStatus(403);
});

test('admin can view history', function () {
    $this->actingAs($this->admin)->get('/bob/history')->assertStatus(200);
});

test('api user cannot view history', function () {
    $this->actingAs(User::factory()->apiUser()->create())
        ->get('/bob/history')
        ->assertStatus(403);
});

test('admin can view radar domains', function () {
    $this->actingAs($this->admin)->get('/radar/domains')->assertStatus(200);
});

test('admin can export controls', function () {
    Measure::factory()->count(2)->create();
    $this->actingAs($this->admin)->get('/export/bobs')->assertStatus(200);
});

test('auditor cannot export controls', function () {
    $this->actingAs($this->auditor)->get('/export/bobs')->assertStatus(403);
});

test('the note of a control must be numeric', function (string $uri, int $status, $note) {
    $measure = Measure::factory()->create(['status' => $status]);
    $measure->controls()->sync([Control::factory()->create()->id]);

    $this->actingAs($this->admin)->post($uri, [
        'id' => $measure->id,
        'name' => $measure->name,
        'objective' => 'objective',
        'plan_date' => now()->format('Y-m-d'),
        'periodicity' => 0,
        'score' => 3,
        'note' => $note,
    ])->assertSessionHasErrors('note');

    expect(Measure::find($measure->id)->note)->toBe($measure->note);
})->with([
    'make' => ['/bob/make', 0],
    'draft' => ['/bob/draft', 0],
    'save' => ['/bob/save', 0],
    'accept' => ['/bob/accept', 1],
    'reject' => ['/bob/reject', 1],
])->with(['abc']);

test('a note above 100 is accepted', function () {
    $measure = Measure::factory()->create(['status' => 0]);
    $measure->controls()->sync([Control::factory()->create()->id]);

    $this->actingAs($this->admin)->post('/bob/draft', [
        'id' => $measure->id,
        'plan_date' => now()->format('Y-m-d'),
        'note' => 150.5,
    ])->assertSessionHasNoErrors()->assertRedirect("/bob/show/{$measure->id}");

    expect((float) Measure::find($measure->id)->note)->toBe(150.5);
});

test('accepting a control keeps its realisation date', function () {
    $measure = Measure::factory()->create([
        'status' => 1,
        'periodicity' => 0,
        'realisation_date' => '2026-01-15',
    ]);
    $measure->controls()->sync([Control::factory()->create()->id]);

    $this->actingAs($this->admin)->post('/bob/accept', [
        'id' => $measure->id,
        'plan_date' => '2026-01-01',
        'realisation_date' => now()->format('Y-m-d'),
        'score' => 3,
    ])->assertRedirect('/bob/index');

    $measure->refresh();
    expect($measure->status)->toBe(2)
        ->and($measure->realisation_date)->toBe('2026-01-15');
});

test('an auditor not assigned to a control cannot make it', function (string $method, string $uri) {
    $measure = Measure::factory()->create(['status' => 0, 'periodicity' => 1]);
    $measure->controls()->sync([Control::factory()->create()->id]);

    $this->actingAs($this->auditor)->call($method, str_replace('{id}', (string) $measure->id, $uri), [
        'id' => $measure->id,
        'score' => 3,
        'plan_date' => $measure->plan_date,
        'realisation_date' => now()->format('Y-m-d'),
    ])->assertStatus(403);

    $measure->refresh();
    expect($measure->status)->toBe(0)
        ->and($measure->next_id)->toBeNull();
})->with([
    'make form' => ['GET', '/bob/make/{id}'],
    'make' => ['POST', '/bob/make'],
    'draft' => ['POST', '/bob/draft'],
    'template' => ['POST', '/bob/template/{id}'],
]);

test('an auditor assigned to a control makes it and plans the next one', function (string $planDate, string $nextDate) {
    $measure = Measure::factory()->create(['status' => 0, 'periodicity' => 1, 'plan_date' => $planDate]);
    $measure->controls()->sync([Control::factory()->create()->id]);
    $measure->users()->sync([$this->auditor->id]);

    $this->actingAs($this->auditor)->get("/bob/make/{$measure->id}")
        ->assertStatus(200)
        ->assertSee($nextDate);

    $this->actingAs($this->auditor)->post('/bob/make', [
        'id' => $measure->id,
        'score' => 3,
    ])->assertRedirect('/bob/index');

    $measure->refresh();
    expect($measure->status)->toBe(2)
        ->and(Measure::find($measure->next_id)->plan_date)->toBe($nextDate);
})->with([
    'mid-month' => ['2026-11-03', '2026-12-03'],
    'end of month' => ['2026-01-31', '2026-02-28'],
]);

test('an auditee assigned to a control proposes it when he makes it', function () {
    $auditee = User::factory()->auditee()->create();
    $measure = Measure::factory()->create(['status' => 0, 'periodicity' => 1]);
    $measure->controls()->sync([Control::factory()->create()->id]);
    $measure->users()->sync([$auditee->id]);

    $this->actingAs($auditee)->get("/bob/make/{$measure->id}")->assertStatus(200);

    $this->actingAs($auditee)->post('/bob/make', [
        'id' => $measure->id,
        'score' => 3,
    ])->assertRedirect('/bob/index');

    $measure->refresh();
    expect($measure->status)->toBe(1)
        ->and($measure->next_id)->toBeNull();
});

test('making a monthly control plans the next one a month later', function () {
    $measure = Measure::factory()->create(['status' => 0, 'periodicity' => 1, 'plan_date' => '2026-11-03']);
    $measure->controls()->sync([Control::factory()->create()->id]);

    $this->actingAs($this->admin)->get("/bob/make/{$measure->id}")
        ->assertStatus(200)
        ->assertSee('value="2026-12-03"', false);

    $this->actingAs($this->admin)->post('/bob/make', [
        'id' => $measure->id,
        'score' => 3,
        'plan_date' => '2026-11-03',
        'realisation_date' => '2026-11-03',
        'next_date' => '2026-12-03',
    ])->assertRedirect('/bob/index');

    $measure->refresh();
    expect($measure->status)->toBe(2)
        ->and(Measure::find($measure->next_id)->plan_date)->toBe('2026-12-03');
});
