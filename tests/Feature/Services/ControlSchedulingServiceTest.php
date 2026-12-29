<?php

use App\Models\Control;
use App\Models\Domain;
use App\Models\Measure;
use App\Services\ControlSchedulingService;
use Carbon\CarbonImmutable;

// Reference date: Monday 2027-01-04, horizon 2027-01-04 to 2028-01-03 (365 days)
function schedToday(): CarbonImmutable
{
    return CarbonImmutable::parse('2027-01-04');
}

function schedDomain(string $title): Domain
{
    return Domain::factory()->create(['title' => $title]);
}

function schedControl(Domain $domain, string $clause): Control
{
    return Control::factory()->create(['domain_id' => $domain->id, 'clause' => $clause]);
}

/** A control to do (status 0), linked to the given security measures */
function schedMeasure(string $planDate, ?int $periodicity = 12, array $controls = [], array $attributes = []): Measure
{
    $measure = Measure::factory()->create(array_merge([
        'plan_date' => $planDate,
        'periodicity' => $periodicity,
        'status' => 0,
        'realisation_date' => null,
        'scope' => null,
    ], $attributes));
    $measure->controls()->attach(array_map(fn (Control $c) => $c->id, $controls));

    return $measure;
}

function schedPlan(array $domains = [], array $scopes = [], string $order = 'interleaved', ?CarbonImmutable $today = null): array
{
    return (new ControlSchedulingService())->plan($today ?? schedToday(), $domains, $scopes, $order);
}

/** Window of ±p/2 as the service computes it */
function schedWindow(string $planDate, int $p): array
{
    $plan = CarbonImmutable::parse($planDate);
    $days = $p % 2 === 1 ? 15 : 0;

    return [
        $plan->subMonthsNoOverflow(intdiv($p, 2))->subDays($days),
        $plan->addMonthsNoOverflow(intdiv($p, 2))->addDays($days),
    ];
}

it('returns an empty plan when there is no control', function () {
    $plan = schedPlan();

    expect($plan['scheduled'])->toBe([])
        ->and($plan['start'])->toBe('2027-01-04')
        ->and($plan['end'])->toBe('2028-01-03');
});

it('places a single control in the middle of the horizon', function () {
    $m = schedMeasure('2027-05-01', 12, [schedControl(schedDomain('A.5'), 'A.5.1')]);

    $plan = schedPlan();

    expect($plan['scheduled'])->toHaveCount(1)
        ->and($plan['scheduled'][0]['id'])->toBe($m->id)
        ->and($plan['scheduled'][0]['new_date'])->toBe('2027-07-06')
        ->and($plan['scheduled'][0]['shift'])->toBe(66);
});

it('spreads annual controls at regular intervals', function () {
    $domain = schedDomain('A.5');
    for ($i = 1; $i <= 12; $i++) {
        // Middle of the horizon: the window covers the whole horizon
        schedMeasure('2027-07-04', 12, [schedControl($domain, "A.5.{$i}")]);
    }

    $dates = collect(schedPlan()['scheduled'])->pluck('new_date')
        ->map(fn ($d) => CarbonImmutable::parse($d))->values();

    expect($dates)->toHaveCount(12);
    for ($i = 1; $i < 12; $i++) {
        $gap = $dates[$i - 1]->diffInDays($dates[$i]);
        // 365 / 12 ≈ 30.4 days, ± the weekend shifts
        expect($gap)->toBeGreaterThanOrEqual(27)->toBeLessThanOrEqual(34);
    }
});

it('never plans on a weekend and keeps every control in its window and the horizon', function () {
    mt_srand(42);
    $domains = [schedDomain('A.5'), schedDomain('A.6'), schedDomain('A.8')];
    $measures = [];
    for ($i = 1; $i <= 60; $i++) {
        $p = [1, 3, 6, 12][$i % 4];
        $date = schedToday()->addDays(mt_rand(0, 364))->toDateString();
        $measures[] = schedMeasure($date, $p, [schedControl($domains[$i % 3], 'A.' . ($i % 3) . ".{$i}")]);
    }

    $plan = schedPlan();

    expect(count($plan['scheduled']) + count($plan['no_slot']) + count($plan['beyond']))->toBe(60);
    foreach ($plan['scheduled'] as $row) {
        $new = CarbonImmutable::parse($row['new_date']);
        [$lo, $hi] = schedWindow($row['plan_date'], $row['periodicity']);
        expect($new->dayOfWeekIso)->toBeLessThan(6)
            ->and($new->betweenIncluded($lo, $hi))->toBeTrue()
            ->and($new->betweenIncluded(schedToday(), CarbonImmutable::parse('2028-01-03')))->toBeTrue();
    }
});

it('moves a weekend slot to the next Monday', function () {
    // Friday 2027-01-08: the single slot falls on Saturday 2027-07-10
    schedMeasure('2027-07-10', 12, [schedControl(schedDomain('A.5'), 'A.5.1')]);

    $plan = schedPlan(today: CarbonImmutable::parse('2027-01-08'));

    expect($plan['scheduled'][0]['new_date'])->toBe('2027-07-12');
});

it('moves a weekend slot to the previous Friday when the Monday is out of the window', function () {
    // Monthly control: window 2027-06-10 to 2027-07-10 (Saturday)
    schedMeasure('2027-06-25', 1, [schedControl(schedDomain('A.5'), 'A.5.1')]);

    $plan = schedPlan(today: CarbonImmutable::parse('2027-01-08'));

    expect($plan['scheduled'][0]['new_date'])->toBe('2027-07-09');
});

it('keeps monthly and quarterly controls in their own window', function () {
    $domain = schedDomain('A.5');
    schedMeasure('2027-03-01', 1, [schedControl($domain, 'A.5.1')]);
    schedMeasure('2027-03-01', 3, [schedControl($domain, 'A.5.2')]);
    // Enough annual controls for a slot about every 15 days
    for ($i = 3; $i <= 24; $i++) {
        schedMeasure('2027-07-04', 12, [schedControl($domain, "A.5.{$i}")]);
    }

    $plan = schedPlan();
    $rows = collect($plan['scheduled'])->keyBy('clause');

    expect($plan['no_slot'])->toBe([]);

    expect(CarbonImmutable::parse($rows['A.5.1']['new_date'])
        ->betweenIncluded('2027-02-14', '2027-03-16'))->toBeTrue()
        ->and(CarbonImmutable::parse($rows['A.5.2']['new_date'])
            ->betweenIncluded('2027-01-14', '2027-04-16'))->toBeTrue();
});

it('widens the window by the extra days', function (int $extraDays, bool $placed) {
    // Single slot on 2027-07-06; the window of the monthly control ends on 2027-06-16
    schedMeasure('2027-06-01', 1, [schedControl(schedDomain('A.5'), 'A.5.1')]);

    $plan = (new ControlSchedulingService())->plan(schedToday(), extraDays: $extraDays);

    expect(array_column($plan['scheduled'], 'new_date'))->toBe($placed ? ['2027-07-06'] : [])
        ->and($plan['no_slot'])->toHaveCount($placed ? 0 : 1);
})->with([[0, false], [19, false], [20, true], [365, true]]);

it('rejects an invalid number of extra days', function (int $extraDays) {
    (new ControlSchedulingService())->plan(schedToday(), extraDays: $extraDays);
})->with([-1, 366])->throws(InvalidArgumentException::class);

it('keeps the date of the controls left without a valid slot', function () {
    $domain = schedDomain('A.5');
    // 40 monthly controls on the same date: their window (31 days) holds about 3 slots
    for ($i = 1; $i <= 40; $i++) {
        schedMeasure('2027-06-15', 1, [schedControl($domain, "A.5.{$i}")]);
    }

    $plan = schedPlan();

    expect($plan['no_slot'])->not->toBeEmpty()
        ->and(count($plan['scheduled']) + count($plan['no_slot']))->toBe(40);
    foreach ($plan['no_slot'] as $row) {
        expect($row['plan_date'])->toBe('2027-06-15');
    }
    foreach ($plan['scheduled'] as $row) {
        expect(CarbonImmutable::parse($row['new_date'])->betweenIncluded('2027-05-31', '2027-06-30'))->toBeTrue();
    }
});

it('lists the late controls apart without moving them', function () {
    $late = schedMeasure('2027-01-03', 12, [schedControl(schedDomain('A.5'), 'A.5.1')]);

    $plan = schedPlan();

    expect($plan['scheduled'])->toBe([])
        ->and(array_column($plan['late'], 'id'))->toBe([$late->id]);
});

it('does not reschedule weekly, one-time, empty and over 12 months periodicities', function () {
    $domain = schedDomain('A.5');
    $weekly = schedMeasure('2027-03-01', -1, [schedControl($domain, 'A.5.1')]);
    $once = schedMeasure('2027-03-01', 0, [schedControl($domain, 'A.5.2')]);
    $none = schedMeasure('2027-03-01', null, [schedControl($domain, 'A.5.3')]);
    $long = schedMeasure('2027-03-01', 24, [schedControl($domain, 'A.5.4')]);

    $plan = schedPlan();
    $reasons = collect($plan['skipped'])->pluck('reason', 'id');

    expect($plan['scheduled'])->toBe([])
        ->and($reasons[$weekly->id])->toBe(ControlSchedulingService::SKIP_WEEKLY)
        ->and($reasons[$once->id])->toBe(ControlSchedulingService::SKIP_ONE_TIME)
        ->and($reasons[$none->id])->toBe(ControlSchedulingService::SKIP_NO_PERIODICITY)
        ->and($reasons[$long->id])->toBe(ControlSchedulingService::SKIP_OVER_12_MONTHS);
});

it('reports the controls planned after the horizon without moving them', function () {
    $beyond = schedMeasure('2028-02-01', 12, [schedControl(schedDomain('A.5'), 'A.5.1')]);

    $plan = schedPlan();

    expect($plan['scheduled'])->toBe([])
        ->and(array_column($plan['beyond'], 'id'))->toBe([$beyond->id]);
});

it('takes the controls of status 0 only, rejected ones included', function () {
    $domain = schedDomain('A.5');
    $todo = schedMeasure('2027-07-04', 12, [schedControl($domain, 'A.5.1')]);
    // Rejected: back to status 0, with the date of the proposal
    $rejected = schedMeasure('2027-07-04', 12, [schedControl($domain, 'A.5.2')], ['realisation_date' => '2026-12-20']);
    schedMeasure('2027-07-04', 12, [schedControl($domain, 'A.5.3')], ['status' => 1, 'realisation_date' => '2026-12-20']);
    schedMeasure('2026-03-01', 12, [schedControl($domain, 'A.5.4')], ['status' => 2, 'realisation_date' => '2026-03-02']);

    $ids = array_column(schedPlan()['scheduled'], 'id');
    sort($ids);

    expect($ids)->toBe([$todo->id, $rejected->id]);
});

it('sorts the clauses in natural order', function () {
    $domain = schedDomain('A.5');
    schedMeasure('2027-07-04', 12, [schedControl($domain, 'A.5.10')]);
    schedMeasure('2027-07-04', 12, [schedControl($domain, 'A.5.2')]);
    schedMeasure('2027-07-04', 12, [schedControl($domain, 'A.5.1')]);

    $plan = schedPlan(order: 'sequential');

    expect(array_column($plan['scheduled'], 'clause'))->toBe(['A.5.1', 'A.5.2', 'A.5.10']);
});

it('sorts domain after domain in sequential order', function () {
    $a10 = schedDomain('A.10');
    $a5 = schedDomain('A.5');
    schedMeasure('2027-07-04', 12, [schedControl($a10, 'A.10.1')]);
    schedMeasure('2027-07-04', 12, [schedControl($a5, 'A.5.2')]);
    schedMeasure('2027-07-04', 12, [schedControl($a5, 'A.5.1')]);

    $plan = schedPlan(order: 'sequential');

    expect(array_column($plan['scheduled'], 'clause'))->toBe(['A.5.1', 'A.5.2', 'A.10.1']);
});

it('interleaves the domains proportionally to their size', function () {
    $a = schedDomain('A');
    $b = schedDomain('B');
    foreach (['A.1', 'A.2', 'A.3', 'A.4'] as $clause) {
        schedMeasure('2027-07-04', 12, [schedControl($a, $clause)]);
    }
    foreach (['B.1', 'B.2'] as $clause) {
        schedMeasure('2027-07-04', 12, [schedControl($b, $clause)]);
    }

    $rows = schedPlan()['scheduled'];
    $dates = array_column($rows, 'new_date');
    $sorted = $dates;
    sort($sorted);

    // Keys: A 1/8 3/8 5/8 7/8, B 2/8 6/8
    expect(array_column($rows, 'clause'))->toBe(['A.1', 'B.1', 'A.2', 'A.3', 'B.2', 'A.4'])
        ->and($dates)->toBe($sorted);
});

it('sorts a control linked to several security measures by its smallest clause', function () {
    $a5 = schedDomain('A.5');
    $a8 = schedDomain('A.8');
    $multi = schedMeasure('2027-07-04', 12, [schedControl($a8, 'A.8.1'), schedControl($a5, 'A.5.3')]);
    schedMeasure('2027-07-04', 12, [schedControl($a5, 'A.5.10')]);

    $rows = schedPlan(order: 'sequential')['scheduled'];

    expect($rows[0]['id'])->toBe($multi->id)
        ->and($rows[0]['domain'])->toBe('A.5')
        ->and($rows[0]['clause'])->toBe('A.5.3');
});

it('orders the controls of the same clause in several scopes by scope, then id', function () {
    $control = schedControl(schedDomain('A.5'), 'A.5.1');
    $site10 = schedMeasure('2027-07-04', 12, [$control], ['scope' => 'Site 10']);
    $site2 = schedMeasure('2027-07-04', 12, [$control], ['scope' => 'Site 2']);
    $noScope = schedMeasure('2027-07-04', 12, [$control]);

    $rows = schedPlan()['scheduled'];

    expect(array_column($rows, 'id'))->toBe([$noScope->id, $site2->id, $site10->id]);
});

it('puts the controls without security measure last', function () {
    $orphan = schedMeasure('2027-07-04', 12);
    schedMeasure('2027-07-04', 12, [schedControl(schedDomain('A.5'), 'A.5.1')]);

    $rows = schedPlan(order: 'sequential')['scheduled'];

    expect($rows[1]['id'])->toBe($orphan->id)
        ->and($rows[1]['domain'])->toBeNull();
});

it('filters on the domains and the scopes', function () {
    $a5 = schedDomain('A.5');
    $a6 = schedDomain('A.6');
    $a8 = schedDomain('A.8');
    $m5 = schedMeasure('2027-07-04', 12, [schedControl($a5, 'A.5.1')], ['scope' => 'Paris']);
    $m6 = schedMeasure('2027-07-04', 12, [schedControl($a6, 'A.6.1')], ['scope' => 'Lyon']);
    $multi = schedMeasure('2027-07-04', 12, [schedControl($a8, 'A.8.1'), schedControl($a5, 'A.5.2')], ['scope' => 'Lyon']);

    $ids = fn (array $plan) => collect($plan['scheduled'])->pluck('id')->sort()->values()->all();

    expect($ids(schedPlan(domains: ['A.8'])))->toBe([$multi->id])
        ->and($ids(schedPlan(domains: ['A.6', 'A.8'])))->toBe([$m6->id, $multi->id])
        ->and($ids(schedPlan(scopes: ['Paris'])))->toBe([$m5->id])
        ->and($ids(schedPlan(domains: ['A.5'], scopes: ['Lyon'])))->toBe([$multi->id])
        ->and(schedPlan(domains: ['Z.9'])['scheduled'])->toBe([])
        ->and(schedPlan(scopes: ['Nowhere'])['scheduled'])->toBe([]);
});

it('gives the same plan on each run', function () {
    $domains = [schedDomain('A.5'), schedDomain('A.6')];
    for ($i = 1; $i <= 20; $i++) {
        schedMeasure(schedToday()->addDays($i * 17)->toDateString(), [1, 3, 6, 12][$i % 4], [schedControl($domains[$i % 2], "A.{$i}")]);
    }

    expect(schedPlan())->toBe(schedPlan());
});

it('rejects an unknown order', function () {
    schedPlan(order: 'random');
})->throws(InvalidArgumentException::class);
