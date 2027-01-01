<?php

use App\Models\Risk;
use App\Models\RiskScoringConfig;
use App\Models\User;
use App\Services\RiskScoringService;

/*
 * The risk pages must show the score and the level of the active formula (issue #803).
 * Each case: formula, expected score, expected threshold index with the default thresholds.
 */
dataset('formulas', [
    'probability_x_impact' => ['probability_x_impact', 9, 1],
    'likelihood_x_impact'  => ['likelihood_x_impact', 12, 1],
    'additive'             => ['additive', 6, 1],
    'max_pi'               => ['max_pi', 3, 1],
    'monarc'               => ['monarc', 18, 1],
]);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
});

afterEach(fn () => RiskScoringConfig::clearCache());

function activateFormula(string $formula): RiskScoringConfig
{
    $defaults = RiskScoringService::defaultsForFormula($formula);
    // The column is not nullable: the configuration form also stores an empty list
    $defaults['probability_levels'] ??= [];

    $config = RiskScoringConfig::create(
        ['name' => $formula, 'formula' => $formula, 'is_active' => false] + $defaults
    );
    $config->activate();

    return $config;
}

function scoredRisk(): Risk
{
    return Risk::create([
        'name' => 'Scored risk',
        'probability' => 3,
        'impact' => 3,
        'exposure' => 2,
        'vulnerability' => 2,
        'status' => 'not_evaluated',
        'review_frequency' => 12,
    ]);
}

/** Background colour of the score badge (the grey badges show the probability and impact values). */
function scoreBadge(string $html, int $score): ?string
{
    return preg_match('/class="badge"\s+style="[^"]*?background:(#(?!7f8c8d)\w+);[^"]*"\s*>\s*' . $score . '\s*<\/span>/', $html, $m)
        ? $m[1]
        : null;
}

test('the list, risk and edit pages show the score and level of the formula', function (string $formula, int $score, int $index) {
    $threshold = activateFormula($formula)->risk_thresholds[$index];
    $risk = scoredRisk();

    foreach ([route('risk.index'), route('risk.show', $risk->id), route('risk.edit', $risk->id)] as $url) {
        $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();

        expect(scoreBadge($html, $score))->toBe($threshold['color'], "$formula: $url");
    }

    $this->get(route('risk.show', $risk->id))->assertSee('<strong>' . e($threshold['label']) . '</strong>', false);
})->with('formulas');

test('the matrix cell has the level of the risks it holds', function (string $formula, int $score, int $index) {
    $threshold = activateFormula($formula)->risk_thresholds[$index];
    scoredRisk();

    $html = $this->actingAs($this->admin)->get(route('risk.matrix'))->assertOk()->getContent();

    preg_match_all('/<td[^>]*background:(#\w+);[^>]*data-href="([^"]*)"/', $html, $cells, PREG_SET_ORDER);

    expect($cells)->toHaveCount(1)
        ->and($cells[0][1])->toBe($threshold['color'])
        ->and($cells[0][2])->toBe("/risk/index?threshold=$index");
})->with('formulas');

test('the level filter finds the risk only at its own level', function (string $formula, int $score, int $index) {
    $config = activateFormula($formula);
    scoredRisk();

    foreach (array_keys($config->risk_thresholds) as $i) {
        $response = $this->actingAs($this->admin)->get(route('risk.index', ['threshold' => $i]))->assertOk();

        expect($response->viewData('risks')->total())->toBe($i === $index ? 1 : 0);
    }
})->with('formulas');
