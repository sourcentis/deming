<?php

namespace App\Services;

use App\Models\Measure;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Spreads the planned dates of the controls to do (Measure, status 0) evenly
 * over the next 12 months (deming:schedule-controls).
 *
 * Rules:
 *  - late controls (plan_date < today) are not moved and listed apart;
 *  - weekly (-1), one-time (0), empty or over 12 months periodicities are not
 *    moved and listed apart, as the controls planned after the horizon;
 *  - a control only moves within ±periodicity/2 of its current date (an odd
 *    number of months gives ⌊p/2⌋ months and 15 days), widened by the extra days
 *    on each side, and within the horizon;
 *  - the controls are sorted by domain title, then clause (natural order); a
 *    control linked to several security measures takes its smallest
 *    (domain title, clause) pair; ties are broken by scope, then id;
 *  - interleaved order (default): each domain is spread proportionally to its
 *    size over the list; sequential order: domain after domain;
 *  - slot i of N falls on start + round((i + 0.5) × days / N); a slot on a
 *    weekend becomes the next Monday, or the previous Friday when the Monday is
 *    out of the control's window;
 *  - the slots are assigned to place as many controls as possible (earliest
 *    deadline first), then as close as possible to the wanted order; a control
 *    left without a slot keeps its date and is reported.
 *
 * plan() computes without writing; apply() writes the changed dates.
 */
class ControlSchedulingService
{
    public const ORDER_INTERLEAVED = 'interleaved';
    public const ORDER_SEQUENTIAL = 'sequential';

    /** Extra days accepted: a year already covers the whole horizon */
    public const MAX_EXTRA_DAYS = 365;

    public const SKIP_WEEKLY = 'weekly';
    public const SKIP_ONE_TIME = 'one_time';
    public const SKIP_NO_PERIODICITY = 'no_periodicity';
    public const SKIP_OVER_12_MONTHS = 'over_12_months';

    /**
     * @param array<int, string> $domains domain titles; empty = all
     * @param array<int, string> $scopes scopes; empty = all
     * @param int $extraDays days added to the maximum shift, on each side
     *
     * @return array{
     *     start: string,
     *     end: string,
     *     scheduled: list<array<string, mixed>>,
     *     late: list<array<string, mixed>>,
     *     skipped: list<array<string, mixed>>,
     *     beyond: list<array<string, mixed>>,
     *     no_slot: list<array<string, mixed>>
     * }
     */
    public function plan(
        CarbonInterface $today,
        array $domains = [],
        array $scopes = [],
        string $order = self::ORDER_INTERLEAVED,
        int $extraDays = 0
    ): array {
        if (! in_array($order, [self::ORDER_INTERLEAVED, self::ORDER_SEQUENTIAL], true)) {
            throw new InvalidArgumentException("Unknown order: {$order}");
        }
        if ($extraDays < 0 || $extraDays > self::MAX_EXTRA_DAYS) {
            throw new InvalidArgumentException("Invalid number of extra days: {$extraDays}");
        }

        $start = CarbonImmutable::parse($today->toDateString());
        $end = $start->addMonthsNoOverflow(12)->subDay();
        $days = (int) $start->diffInDays($end) + 1;

        $result = [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'scheduled' => [],
            'late' => [],
            'skipped' => [],
            'beyond' => [],
            'no_slot' => [],
        ];

        $items = [];
        foreach ($this->candidates($domains, $scopes) as $item) {
            $plan = CarbonImmutable::parse($item['plan_date'])->startOfDay();
            $item['plan_date'] = $plan->toDateString();
            $p = $item['periodicity'];

            if ($plan->lt($start)) {
                $result['late'][] = $item;
            } elseif ($p === null) {
                $result['skipped'][] = $item + ['reason' => self::SKIP_NO_PERIODICITY];
            } elseif ($p === -1) {
                $result['skipped'][] = $item + ['reason' => self::SKIP_WEEKLY];
            } elseif ($p === 0) {
                $result['skipped'][] = $item + ['reason' => self::SKIP_ONE_TIME];
            } elseif ($p < 0 || $p > 12) {
                $result['skipped'][] = $item + ['reason' => self::SKIP_OVER_12_MONTHS];
            } elseif ($plan->gt($end)) {
                $result['beyond'][] = $item;
            } else {
                [$lo, $hi] = $this->window($plan, $p, $extraDays);
                $item['window_lo'] = max(0, (int) $start->diffInDays($lo, false));
                $item['window_hi'] = min($days - 1, (int) $start->diffInDays($hi, false));
                $items[] = $item;
            }
        }

        if ($items === []) {
            return $result;
        }

        $items = $order === self::ORDER_INTERLEAVED
            ? $this->interleave($items)
            : $this->sortSequential($items);

        $assigned = $this->assign($items, $this->slots(count($items), $days, $start), $start);

        foreach ($items as $rank => $item) {
            unset($item['window_lo'], $item['window_hi']);
            if (! isset($assigned[$rank])) {
                $result['no_slot'][] = $item;
                continue;
            }
            $new = $start->addDays($assigned[$rank]);
            $result['scheduled'][] = $item + [
                'new_date' => $new->toDateString(),
                'shift' => (int) CarbonImmutable::parse($item['plan_date'])->diffInDays($new, false),
            ];
        }

        return $result;
    }

    /**
     * Writes the new dates of the plan in a single transaction, as $actor
     * (who appears in the audit log). A control whose status or date changed
     * since the plan was computed is left untouched.
     *
     * @return int number of controls updated
     */
    public function apply(array $plan, User $actor): int
    {
        $previous = Auth::user();
        Auth::setUser($actor);

        try {
            return DB::transaction(function () use ($plan): int {
                $count = 0;
                foreach ($plan['scheduled'] as $row) {
                    if ($row['new_date'] === $row['plan_date']) {
                        continue;
                    }
                    $measure = Measure::query()->whereKey($row['id'])->where('status', 0)->first();
                    if ($measure === null
                        || CarbonImmutable::parse($measure->plan_date)->toDateString() !== $row['plan_date']) {
                        continue;
                    }
                    $measure->plan_date = $row['new_date'];
                    // Eloquent save: the Auditable trait logs the change
                    $measure->save();
                    $count++;
                }

                return $count;
            });
        } finally {
            if ($previous !== null) {
                Auth::setUser($previous);
            } else {
                Auth::forgetUser();
            }
        }
    }

    /**
     * Controls to do (status 0), with the security measures they are linked to.
     * Two queries, independent of the number of controls.
     *
     * @return list<array<string, mixed>>
     */
    private function candidates(array $domains, array $scopes): array
    {
        $query = DB::table('measures')
            ->select('id', 'name', 'scope', 'plan_date', 'periodicity')
            ->where('status', 0)
            ->orderBy('id');
        if ($scopes !== []) {
            $query->whereIn('scope', $scopes);
        }
        $measures = $query->get();

        $links = DB::table('control_measure')
            ->join('measures', 'measures.id', '=', 'control_measure.measure_id')
            ->join('controls', 'controls.id', '=', 'control_measure.control_id')
            ->join('domains', 'domains.id', '=', 'controls.domain_id')
            ->where('measures.status', 0)
            ->select('control_measure.measure_id', 'controls.clause', 'domains.title')
            ->get()
            ->groupBy('measure_id');

        $items = [];
        foreach ($measures as $measure) {
            $measureLinks = $links->get($measure->id, collect());

            if ($domains !== [] && ! $measureLinks->contains(fn ($l) => in_array($l->title, $domains, true))) {
                continue;
            }

            // Smallest (domain title, clause) pair, in natural order
            $key = null;
            foreach ($measureLinks as $link) {
                $pair = [(string) $link->title, (string) $link->clause];
                if ($key === null || $this->comparePair($pair, $key) < 0) {
                    $key = $pair;
                }
            }

            $items[] = [
                'id' => (int) $measure->id,
                'name' => $measure->name,
                'scope' => $measure->scope,
                'domain' => $key[0] ?? null,
                'clause' => $key[1] ?? null,
                'periodicity' => $measure->periodicity === null ? null : (int) $measure->periodicity,
                'plan_date' => (string) $measure->plan_date,
            ];
        }

        return $items;
    }

    /**
     * Window of ±(periodicity/2 + extra days) around the planned date.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function window(CarbonImmutable $plan, int $periodicity, int $extraDays): array
    {
        $months = intdiv($periodicity, 2);
        $days = ($periodicity % 2 === 1 ? 15 : 0) + $extraDays;

        return [
            $plan->subMonthsNoOverflow($months)->subDays($days),
            $plan->addMonthsNoOverflow($months)->addDays($days),
        ];
    }

    private function comparePair(array $a, array $b): int
    {
        return strnatcasecmp($a[0], $b[0]) ?: strnatcasecmp($a[1], $b[1]);
    }

    /** Order inside a domain: clause, then scope (empty first), then id */
    private function compareInDomain(array $a, array $b): int
    {
        return strnatcasecmp((string) $a['clause'], (string) $b['clause'])
            ?: (($a['scope'] === null) <=> ($b['scope'] === null)) * -1
            ?: strnatcasecmp((string) $a['scope'], (string) $b['scope'])
            ?: $a['id'] <=> $b['id'];
    }

    /** Domain order: natural order of the titles, controls without domain last */
    private function compareDomains(?string $a, ?string $b): int
    {
        if ($a === null || $b === null) {
            return ($a === null) <=> ($b === null);
        }

        return strnatcasecmp($a, $b);
    }

    private function sortSequential(array $items): array
    {
        usort($items, fn ($a, $b) => $this->compareDomains($a['domain'], $b['domain'])
            ?: $this->compareInDomain($a, $b));

        return $items;
    }

    /**
     * Proportional interleaving: the j-th control of a domain of n controls
     * gets the key (j + 0.5) / n; the list is sorted by key, then domain.
     */
    private function interleave(array $items): array
    {
        $groups = [];
        foreach ($items as $item) {
            $groups[$item['domain'] ?? "\0none"][] = $item;
        }
        $titles = array_keys($groups);
        usort($titles, fn ($a, $b) => $this->compareDomains(
            $a === "\0none" ? null : (string) $a,
            $b === "\0none" ? null : (string) $b
        ));

        $keyed = [];
        foreach ($titles as $domainRank => $title) {
            $group = $groups[$title];
            usort($group, fn ($a, $b) => $this->compareInDomain($a, $b));
            $n = count($group);
            foreach ($group as $j => $item) {
                $keyed[] = ['num' => 2 * $j + 1, 'den' => $n, 'domain' => $domainRank, 'item' => $item];
            }
        }

        // Exact comparison of (2j + 1) / 2n by cross multiplication
        usort($keyed, fn ($a, $b) => ($a['num'] * $b['den']) <=> ($b['num'] * $a['den'])
            ?: $a['domain'] <=> $b['domain']);

        return array_column($keyed, 'item');
    }

    /**
     * Slots as day offsets from the start: [lo, hi] is a single working day,
     * or [Friday, Monday] for a slot falling on a weekend.
     *
     * @return list<array{0: int, 1: int}>
     */
    private function slots(int $count, int $days, CarbonImmutable $start): array
    {
        $slots = [];
        for ($i = 0; $i < $count; $i++) {
            $offset = min($days - 1, (int) round(($i + 0.5) * $days / $count));
            $dow = $start->addDays($offset)->dayOfWeekIso; // 6 = Saturday, 7 = Sunday
            if ($dow < 6) {
                $slots[] = [$offset, $offset];
                continue;
            }
            $friday = $offset - ($dow - 5);
            $monday = $offset + (8 - $dow);
            $lo = $friday >= 0 ? $friday : $monday;
            $hi = $monday <= $days - 1 ? $monday : $friday;
            $slots[] = [$lo, $hi];
        }

        return $slots;
    }

    /**
     * Assigns the slots to the items (in wanted order): as many items as
     * possible, then the item of smallest rank at each slot. Returns the day
     * offset of each placed item, by rank.
     *
     * @return array<int, int>
     */
    private function assign(array $items, array $slots, CarbonImmutable $start): array
    {
        $n = count($slots);

        // Range of compatible slots [a, b] of each item
        $ranges = [];
        foreach ($items as $rank => $item) {
            $a = 0;
            while ($a < $n && $slots[$a][1] < $item['window_lo']) {
                $a++;
            }
            $b = $n - 1;
            while ($b >= 0 && $slots[$b][0] > $item['window_hi']) {
                $b--;
            }
            if ($a <= $b) {
                $ranges[$rank] = [$a, $b];
            }
        }

        // Keep only the items an earliest-deadline-first matching can place
        $remaining = $this->edfPlaced($ranges, 0, $n);
        $ranges = array_intersect_key($ranges, $remaining);

        $result = [];
        for ($k = 0; $k < $n && $ranges !== []; $k++) {
            $candidates = [];
            $urgent = null;
            foreach ($ranges as $rank => [$a, $b]) {
                if ($a <= $k && $k <= $b) {
                    $candidates[] = $rank;
                    if ($urgent === null || $b < $ranges[$urgent][1]
                        || ($b === $ranges[$urgent][1] && $rank < $urgent)) {
                        $urgent = $rank;
                    }
                }
            }
            if ($candidates === []) {
                continue;
            }
            sort($candidates);

            $chosen = $urgent;
            foreach ($candidates as $rank) {
                if ($rank === $urgent) {
                    break;
                }
                $rest = $ranges;
                unset($rest[$rank]);
                if (count($this->edfPlaced($rest, $k + 1, $n)) === count($rest)) {
                    $chosen = $rank;
                    break;
                }
            }

            $result[$chosen] = $this->day($slots[$k], $items[$chosen], $start);
            unset($ranges[$chosen]);
        }

        // A weekend slot whose Friday and Monday are both out of the window
        return array_filter($result, fn ($day) => $day !== null);
    }

    /**
     * Earliest-deadline-first matching of the items on the slots from..n-1.
     *
     * @param array<int, array{0: int, 1: int}> $ranges
     *
     * @return array<int, true> placed items, by rank
     */
    private function edfPlaced(array $ranges, int $from, int $n): array
    {
        $byStart = [];
        foreach ($ranges as $rank => [$a, $b]) {
            $byStart[max($a, $from)][] = [$b, $rank];
        }

        $heap = new \SplPriorityQueue();
        $heap->setExtractFlags(\SplPriorityQueue::EXTR_DATA);
        $placed = [];
        for ($k = $from; $k < $n; $k++) {
            foreach ($byStart[$k] ?? [] as [$b, $rank]) {
                // Max-heap: negate to get the smallest deadline, then rank
                $heap->insert([$b, $rank], [-$b, -$rank]);
            }
            while (! $heap->isEmpty()) {
                [$b, $rank] = $heap->extract();
                if ($b >= $k) {
                    $placed[$rank] = true;
                    break;
                }
            }
        }

        return $placed;
    }

    /** Day of a slot for an item: the working day, or Monday, or Friday */
    private function day(array $slot, array $item, CarbonImmutable $start): ?int
    {
        [$lo, $hi] = $slot;
        foreach ([$hi, $lo] as $day) {
            if ($day >= $item['window_lo'] && $day <= $item['window_hi']
                && $start->addDays($day)->dayOfWeekIso < 6) {
                return $day;
            }
        }

        return null;
    }
}
