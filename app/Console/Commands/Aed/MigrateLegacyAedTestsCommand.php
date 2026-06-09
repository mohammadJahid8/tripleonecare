<?php

namespace App\Console\Commands\Aed;

use App\Models\AedAudit;
use App\Models\AedDevice;
use App\Models\AedTest;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MigrateLegacyAedTestsCommand extends Command
{
    protected $signature = 'aed:migrate-legacy {--dry-run : Report what would happen without writing}';

    protected $description = 'Backfill the new 3-entity AED model from the flat aed_tests table.';

    private const DRY_RUN_ROLLBACK_MESSAGE = 'DRY RUN — rolling back transaction.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->line($dryRun ? 'DRY RUN — no changes will be written.' : 'LIVE RUN — writing changes.');

        $tests = AedTest::query()
            ->orderBy('tested_at')
            ->get();

        if ($tests->isEmpty()) {
            $this->info('No aed_tests rows found. Nothing to migrate.');

            return self::SUCCESS;
        }

        $stats = [
            'total' => $tests->count(),
            'skipped_no_serial' => 0,
            'skipped_no_location' => 0,
            'devices_created' => 0,
            'devices_existing' => 0,
            'audits_created' => 0,
            'location_conflicts' => [],
        ];

        try {
            DB::transaction(function () use ($tests, $dryRun, &$stats): void {
                $bySerial = $tests->groupBy('aed_serial');

                foreach ($bySerial as $serial => $rows) {
                    $this->migrateSerialGroup(
                        $serial === '' ? null : $serial,
                        $rows,
                        $dryRun,
                        $stats,
                    );
                }

                if ($dryRun) {
                    throw new RuntimeException(self::DRY_RUN_ROLLBACK_MESSAGE);
                }
            });
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== self::DRY_RUN_ROLLBACK_MESSAGE) {
                throw $e;
            }
        }

        return $this->printSummary($stats);
    }

    /**
     * @param  Collection<int, AedTest>  $rows
     * @param  array<string, mixed>  $stats
     */
    private function migrateSerialGroup(?string $serial, Collection $rows, bool $dryRun, array &$stats): void
    {
        if (blank($serial)) {
            $stats['skipped_no_serial'] += $rows->count();

            return;
        }

        $primary = $rows->sortByDesc('tested_at')->first();

        if (blank($primary->customer_location_id)) {
            $stats['skipped_no_location'] += $rows->count();

            return;
        }

        $locationIds = $rows
            ->pluck('customer_location_id')
            ->filter()
            ->unique();

        if ($locationIds->count() > 1) {
            $stats['location_conflicts'][] = [
                'serial' => $serial,
                'location_ids' => $locationIds->values()->all(),
                'chosen' => $primary->customer_location_id,
            ];
        }

        $device = AedDevice::query()->where('serial', $serial)->first();

        if (! $device) {
            if ($dryRun) {
                $stats['devices_created']++;
            } else {
                $device = AedDevice::create([
                    'customer_location_id' => $primary->customer_location_id,
                    'manufacturer' => 'Unknown',
                    'model' => 'Unknown',
                    'serial' => $serial,
                ]);
                $stats['devices_created']++;
            }
        } else {
            $stats['devices_existing']++;
        }

        foreach ($rows as $test) {
            if ($dryRun) {
                $stats['audits_created']++;

                continue;
            }

            AedAudit::create([
                'aed_device_id' => $device->id,
                'auditor_user_id' => $test->tested_by,
                'audit_date' => $test->tested_at?->toDateString() ?? now()->toDateString(),
                'next_audit_date' => $test->next_test_due?->toDateString(),
                'joules_test_result' => $this->mapResult($test->result),
                'notes' => $test->notes,
                'photos' => $test->photos,
            ]);
            $stats['audits_created']++;
        }
    }

    private function mapResult(mixed $result): string
    {
        if ($result === null) {
            return 'UNKNOWN';
        }

        if (is_object($result) && property_exists($result, 'value')) {
            return (string) $result->value;
        }

        return (string) $result;
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    private function printSummary(array $stats): int
    {
        $this->newLine();
        $this->info('Migration summary:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['aed_tests rows scanned', $stats['total']],
                ['Skipped (null serial)', $stats['skipped_no_serial']],
                ['Skipped (null customer_location_id)', $stats['skipped_no_location']],
                ['New aed_devices created', $stats['devices_created']],
                ['Existing aed_devices reused', $stats['devices_existing']],
                ['aed_audits created', $stats['audits_created']],
                ['Devices with location conflicts', count($stats['location_conflicts'])],
            ]
        );

        if (! empty($stats['location_conflicts'])) {
            $this->newLine();
            $this->warn('Location conflicts (multiple customer locations per serial — review):');
            foreach ($stats['location_conflicts'] as $conflict) {
                $this->line(sprintf(
                    '  Serial %s — locations [%s] — chose %d',
                    $conflict['serial'],
                    implode(',', $conflict['location_ids']),
                    $conflict['chosen'],
                ));
            }
        }

        return self::SUCCESS;
    }
}
