<?php

use App\Models\Control;
use App\Models\Domain;
use App\Models\Measure;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('guest is redirected to login', function () {
    $this->get('/global-search?q=test')->assertRedirect('/login');
});

test('admin can perform a global search', function () {
    Domain::factory()->create(['title' => 'Security Policies']);
    Measure::factory()->create(['name' => 'Access Control Policy']);

    // GlobalSearchController uses 'search' parameter, not 'q'
    $this->actingAs($this->admin)
        ->get('/global-search?search=policy')
        ->assertStatus(200);
});

test('api user cannot perform global search', function () {
    $this->actingAs(User::factory()->apiUser()->create())
        ->get('/global-search?search=test')
        ->assertStatus(403);
});

test('search with no query redirects back', function () {
    // Without 'search' param, controller redirects back
    $this->actingAs($this->admin)
        ->get('/global-search')
        ->assertRedirect();
});

test('search shows the scope of a control between dashes', function () {
    $measure = Measure::factory()->create(['name' => 'Backup test']);
    $measure->scope = 'Datacenter';
    $measure->save();

    $this->actingAs($this->admin)
        ->get('/global-search?search=Backup')
        ->assertStatus(200)
        ->assertSeeInOrder(['Backup test', '- Datacenter -', "/bob/show/{$measure->id}"], false);
});

test('search sorts the controls by title, clause and plan date', function () {
    $clauseB = Control::factory()->create(['clause' => 'B.1']);
    $clauseA = Control::factory()->create(['clause' => 'A.1']);

    $late = Measure::factory()->create(['name' => 'Zeta sorted', 'plan_date' => '2026-03-01']);
    $early = Measure::factory()->create(['name' => 'Zeta sorted', 'plan_date' => '2026-01-01']);
    $other = Measure::factory()->create(['name' => 'Zeta sorted', 'plan_date' => '2025-01-01']);
    $first = Measure::factory()->create(['name' => 'Alpha sorted']);
    $late->controls()->attach($clauseA);
    $early->controls()->attach($clauseA);
    $other->controls()->attach($clauseB);

    $this->actingAs($this->admin)
        ->get('/global-search?search=sorted')
        ->assertStatus(200)
        ->assertSeeInOrder([
            "/bob/show/{$first->id}",
            "/bob/show/{$early->id}",
            "/bob/show/{$late->id}",
            "/bob/show/{$other->id}",
        ], false);
});
