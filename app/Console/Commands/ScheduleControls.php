<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ControlSchedulingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ScheduleControls extends Command
{
    /** User recorded in the audit log for the changes */
    private const ACTOR_ID = 1;

    protected $signature = 'deming:schedule-controls
                            {--domain=* : Only the controls linked to this domain (title), repeatable}
                            {--scope=* : Only the controls of this scope, repeatable}
                            {--order=interleaved : interleaved (domains mixed) or sequential (domain after domain)}
                            {--extra-days=0 : Days added to the maximum shift of each control (half its periodicity), 0 to 365}
                            {--force : Write the new dates (dry run otherwise)}';

    protected $description = 'Spread the planned dates of the controls to do evenly over the next 12 months';

    public function handle(ControlSchedulingService $service): int
    {
        $order = (string) $this->option('order');
        if (! in_array($order, [ControlSchedulingService::ORDER_INTERLEAVED, ControlSchedulingService::ORDER_SEQUENTIAL], true)) {
            $this->components->error("Unknown order: {$order} (interleaved or sequential)");

            return self::FAILURE;
        }

        $extraDays = (string) $this->option('extra-days');
        if (! ctype_digit($extraDays) || (int) $extraDays > ControlSchedulingService::MAX_EXTRA_DAYS) {
            $this->components->error("Invalid --extra-days: {$extraDays} (0 to " . ControlSchedulingService::MAX_EXTRA_DAYS . ')');

            return self::FAILURE;
        }

        $actor = null;
        if ($this->option('force')) {
            $actor = User::find(self::ACTOR_ID);
            if ($actor === null) {
                $this->components->error('User #' . self::ACTOR_ID . ' not found: it is recorded in the logs.');

                return self::FAILURE;
            }
        }

        $plan = $service->plan(
            Carbon::today(),
            $this->listOption('domain'),
            $this->listOption('scope'),
            $order,
            (int) $extraDays
        );

        $this->components->info("Horizon: {$plan['start']} to {$plan['end']} ({$order} order)");

        $moved = array_values(array_filter($plan['scheduled'], fn ($r) => $r['new_date'] !== $r['plan_date']));

        if ($plan['scheduled'] === []) {
            $this->components->warn('No control to schedule.');
        } else {
            $this->table(
                ['ID', 'Domain', 'Clause', 'Scope', 'Name', 'Period.', 'Current', 'New', 'Days'],
                array_map(fn ($r) => [
                    $r['id'],
                    $r['domain'] ?? '-',
                    $r['clause'] ?? '-',
                    $r['scope'] ?? '',
                    Str::limit((string) $r['name'], 40),
                    $r['periodicity'],
                    $r['plan_date'],
                    $r['new_date'],
                    $r['shift'] > 0 ? '+' . $r['shift'] : (string) $r['shift'],
                ], $plan['scheduled'])
            );
        }

        $this->listing('Late controls, not moved', $plan['late']);
        $this->listing('Controls not moved (periodicity)', $plan['skipped'], true);
        $this->listing('Controls planned after the horizon, not moved', $plan['beyond']);
        $this->listing('Controls without a valid slot, not moved', $plan['no_slot']);

        $summary = count($moved) . ' control(s) to move, '
            . (count($plan['scheduled']) - count($moved)) . ' unchanged, '
            . count($plan['late']) . ' late, '
            . count($plan['skipped']) . ' skipped, '
            . count($plan['beyond']) . ' after the horizon, '
            . count($plan['no_slot']) . ' without slot.';
        $this->components->info($summary);

        if ($actor === null) {
            $this->components->info('Dry run: nothing was written. Use --force to apply.');

            return self::SUCCESS;
        }

        $count = $service->apply($plan, $actor);
        Log::info("ScheduleControls - {$count} control(s) rescheduled.");
        $this->components->info("{$count} control(s) updated.");

        return self::SUCCESS;
    }

    /** @return list<string> values of a repeatable option, empty ones removed */
    private function listOption(string $name): array
    {
        return array_values(array_filter(
            array_map('strval', (array) $this->option($name)),
            fn (string $value) => $value !== ''
        ));
    }

    private function listing(string $title, array $rows, bool $withReason = false): void
    {
        if ($rows === []) {
            return;
        }

        $this->newLine();
        $this->line("<comment>{$title}</comment>");
        $headers = ['ID', 'Domain', 'Clause', 'Scope', 'Name', 'Period.', 'Planned'];
        if ($withReason) {
            $headers[] = 'Reason';
        }
        $this->table($headers, array_map(function ($r) use ($withReason) {
            $line = [
                $r['id'],
                $r['domain'] ?? '-',
                $r['clause'] ?? '-',
                $r['scope'] ?? '',
                Str::limit((string) $r['name'], 40),
                $r['periodicity'] ?? '',
                $r['plan_date'],
            ];
            if ($withReason) {
                $line[] = $r['reason'];
            }

            return $line;
        }, $rows));
    }
}
