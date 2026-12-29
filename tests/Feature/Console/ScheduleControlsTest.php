<?php

use App\Models\AuditLog;
use App\Models\Control;
use App\Models\Domain;
use App\Models\Measure;
use App\Models\User;
use App\Services\ControlSchedulingService;
use Carbon\Carbon;

function scheduleCommandMeasure(string $planDate, array $attributes = []): Measure
{
    static $clause = 0;
    $clause++;
    $domain = Domain::firstWhere('title', 'A.5') ?? Domain::factory()->create(['title' => 'A.5']);
    $measure = Measure::factory()->create(array_merge([
        'plan_date' => $planDate,
        'periodicity' => 12,
        'status' => 0,
        'realisation_date' => null,
    ], $attributes));
    $measure->controls()->attach(Control::factory()->create(['domain_id' => $domain->id, 'clause' => "A.5.{$clause}"])->id);

    return $measure;
}

beforeEach(function () {
    // Monday 2027-01-04: the single slot of a plan falls on 2027-07-06
    Carbon::setTestNow('2027-01-04 10:00:00');
    $this->admin = User::factory()->create(['id' => 1]);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('shows the plan without writing anything by default', function () {
    $measure = scheduleCommandMeasure('2027-05-01');
    $logs = AuditLog::count();

    $this->artisan('deming:schedule-controls')
        ->expectsOutputToContain('2027-07-06')
        ->expectsOutputToContain('Dry run: nothing was written')
        ->assertSuccessful();

    expect($measure->fresh()->plan_date)->toBe('2027-05-01')
        ->and(AuditLog::count())->toBe($logs);
});

it('writes the new dates with --force and logs each change as user 1', function () {
    $moved = scheduleCommandMeasure('2027-05-01');
    $logs = AuditLog::count();

    $this->artisan('deming:schedule-controls', ['--force' => true])
        ->expectsOutputToContain('1 control(s) updated.')
        ->assertSuccessful();

    $entries = AuditLog::orderBy('id')->skip($logs)->take(100)->get();

    expect($moved->fresh()->plan_date)->toBe('2027-07-06')
        ->and($entries)->toHaveCount(1)
        ->and($entries[0]->description)->toBe('updated')
        ->and($entries[0]->subject_type)->toBe(Measure::class)
        ->and($entries[0]->subject_id)->toBe($moved->id)
        ->and($entries[0]->user_id)->toBe(1);
});

it('writes nothing for a control whose date does not change', function () {
    $measure = scheduleCommandMeasure('2027-07-06');
    $logs = AuditLog::count();

    $this->artisan('deming:schedule-controls', ['--force' => true])
        ->expectsOutputToContain('0 control(s) updated.')
        ->assertSuccessful();

    expect($measure->fresh()->plan_date)->toBe('2027-07-06')
        ->and(AuditLog::count())->toBe($logs);
});

it('never touches the controls made', function () {
    $done = scheduleCommandMeasure('2027-05-01', ['status' => 2, 'realisation_date' => '2026-12-01']);
    $proposed = scheduleCommandMeasure('2027-05-01', ['status' => 1, 'realisation_date' => '2026-12-01']);

    $this->artisan('deming:schedule-controls', ['--force' => true])
        ->expectsOutputToContain('No control to schedule.')
        ->assertSuccessful();

    expect($done->fresh()->plan_date)->toBe('2027-05-01')
        ->and($proposed->fresh()->plan_date)->toBe('2027-05-01');
});

it('lists the late controls apart', function () {
    $late = scheduleCommandMeasure('2026-12-01', ['name' => 'Late backup check']);

    $this->artisan('deming:schedule-controls')
        ->expectsOutputToContain('Late controls, not moved')
        ->expectsOutputToContain('Late backup check')
        ->assertSuccessful();

    expect($late->fresh()->plan_date)->toBe('2026-12-01');
});

it('rolls every change back when one save fails', function () {
    $first = scheduleCommandMeasure('2027-02-01');
    $second = scheduleCommandMeasure('2027-11-01');
    $plan = (new ControlSchedulingService())->plan(Carbon::today());

    $saves = 0;
    Measure::updating(function () use (&$saves) {
        if (++$saves === 2) {
            throw new RuntimeException('disk full');
        }
    });

    expect(fn () => (new ControlSchedulingService())->apply($plan, $this->admin))
        ->toThrow(RuntimeException::class);

    expect($first->fresh()->plan_date)->toBe('2027-02-01')
        ->and($second->fresh()->plan_date)->toBe('2027-11-01');
});

it('filters on the domain and the scope options', function () {
    $paris = scheduleCommandMeasure('2027-05-01', ['scope' => 'Paris']);
    $lyon = scheduleCommandMeasure('2027-05-01', ['scope' => 'Lyon']);

    $this->artisan('deming:schedule-controls', ['--scope' => ['Paris'], '--domain' => ['A.5'], '--force' => true])
        ->assertSuccessful();

    expect($paris->fresh()->plan_date)->toBe('2027-07-06')
        ->and($lyon->fresh()->plan_date)->toBe('2027-05-01');
});

it('fails on an unknown order', function () {
    $this->artisan('deming:schedule-controls', ['--order' => 'random'])
        ->expectsOutputToContain('Unknown order')
        ->assertFailed();
});

it('moves a control further with --extra-days', function () {
    $measure = scheduleCommandMeasure('2027-06-01', ['periodicity' => 1]);

    $this->artisan('deming:schedule-controls', ['--force' => true])->assertSuccessful();
    expect($measure->fresh()->plan_date)->toBe('2027-06-01');

    $this->artisan('deming:schedule-controls', ['--extra-days' => '20', '--force' => true])->assertSuccessful();
    expect($measure->fresh()->plan_date)->toBe('2027-07-06');
});

it('fails on an invalid number of extra days', function (string $value) {
    $this->artisan('deming:schedule-controls', ['--extra-days' => $value])
        ->expectsOutputToContain('Invalid --extra-days')
        ->assertFailed();
})->with(['-5', 'abc', '1.5', '', '366']);

it('fails with --force when user 1 does not exist', function () {
    $this->admin->delete();
    $measure = scheduleCommandMeasure('2027-05-01');

    $this->artisan('deming:schedule-controls', ['--force' => true])
        ->assertFailed();

    expect($measure->fresh()->plan_date)->toBe('2027-05-01');
});
