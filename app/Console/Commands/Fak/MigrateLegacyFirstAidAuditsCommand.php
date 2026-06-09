<?php

namespace App\Console\Commands\Fak;

use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitInstance;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use stdClass;

class MigrateLegacyFirstAidAuditsCommand extends Command
{
    protected $signature = 'fak:migrate-legacy {--dry-run : Report what would happen without writing}';

    protected $description = 'Backfill the new 3-entity FAK model from the flat first_aid_audits table.';

    private const DRY_RUN_ROLLBACK_MESSAGE = 'DRY RUN — rolling back transaction.';

    private const VALID_ACTIONS = ['ok', 'replaced_on_site', 'requires_warehouse_replacement'];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->line($dryRun ? 'DRY RUN — no changes will be written.' : 'LIVE RUN — writing changes.');

        /** @var Collection<int, stdClass> $rows */
        $rows = DB::table('first_aid_audits')
            ->whereNull('deleted_at')
            ->orderBy('audited_at')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('No first_aid_audits rows found. Nothing to migrate.');

            return self::SUCCESS;
        }

        $stats = [
            'total' => $rows->count(),
            'skipped_null_kit_type' => 0,
            'skipped_null_location' => 0,
            'instances_created' => 0,
            'instances_existing' => 0,
            'audits_created' => 0,
            'items_created' => 0,
            'items_action_defaulted' => 0,
        ];

        try {
            DB::transaction(function () use ($rows, $dryRun, &$stats): void {
                $grouped = $rows->groupBy(
                    fn (stdClass $row): string => ($row->kit_type_id ?? 'null').'|'.($row->customer_location_id ?? 'null'),
                );

                foreach ($grouped as $groupRows) {
                    /** @var stdClass $first */
                    $first = $groupRows->first();

                    if (blank($first->kit_type_id)) {
                        $stats['skipped_null_kit_type'] += $groupRows->count();

                        continue;
                    }

                    if (blank($first->customer_location_id)) {
                        $stats['skipped_null_location'] += $groupRows->count();

                        continue;
                    }

                    $this->migrateGroup(
                        (int) $first->kit_type_id,
                        (int) $first->customer_location_id,
                        $groupRows,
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
     * @param  Collection<int, stdClass>  $groupRows
     * @param  array<string, mixed>  $stats
     */
    private function migrateGroup(int $kitTypeId, int $locationId, Collection $groupRows, bool $dryRun, array &$stats): void
    {
        $instance = KitInstance::query()
            ->where('kit_type_id', $kitTypeId)
            ->where('customer_location_id', $locationId)
            ->first();

        if (! $instance) {
            if ($dryRun) {
                $stats['instances_created']++;
            } else {
                $instance = KitInstance::create([
                    'kit_type_id' => $kitTypeId,
                    'customer_location_id' => $locationId,
                ]);
                $stats['instances_created']++;
            }
        } else {
            $stats['instances_existing']++;
        }

        foreach ($groupRows as $row) {
            if ($dryRun) {
                $stats['audits_created']++;
                $stats['items_created'] += count($this->parseItems($row->items));

                continue;
            }

            $audit = KitAudit::create([
                'kit_instance_id' => $instance->id,
                'auditor_user_id' => $row->auditor_id,
                'audit_date' => $row->audited_at,
                'next_audit_date' => $row->next_audit_due,
                'notes' => $row->notes,
                'photos' => $this->decodeJson($row->photos),
            ]);
            $stats['audits_created']++;

            foreach ($this->parseItems($row->items) as $item) {
                $action = in_array($item['action'], self::VALID_ACTIONS, true)
                    ? $item['action']
                    : 'ok';

                if ($action !== $item['action']) {
                    $stats['items_action_defaulted']++;
                }

                KitAuditItem::create([
                    'kit_audit_id' => $audit->id,
                    'item_name' => $item['item_name'],
                    'required_qty' => $item['required_qty'],
                    'qty_found' => $item['qty_found'],
                    'action' => $action,
                ]);
                $stats['items_created']++;
            }
        }
    }

    /**
     * Parse the legacy `items` JSON blob into a normalised array.
     * Common shapes: [{name, qty_required, qty_found, action}, ...] or [{name, qty}, ...].
     *
     * @return list<array{item_name: string, required_qty: int, qty_found: int, action: string}>
     */
    private function parseItems(mixed $itemsJson): array
    {
        $decoded = $this->decodeJson($itemsJson);

        if (! is_array($decoded) || $decoded === []) {
            return [];
        }

        $parsed = [];

        foreach ($decoded as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $name = $entry['name'] ?? $entry['item_name'] ?? null;
            if (! is_string($name) || $name === '') {
                continue;
            }

            $parsed[] = [
                'item_name' => $name,
                'required_qty' => (int) ($entry['qty_required'] ?? $entry['required_qty'] ?? $entry['qty'] ?? 0),
                'qty_found' => (int) ($entry['qty_found'] ?? 0),
                'action' => (string) ($entry['action'] ?? 'ok'),
            ];
        }

        return $parsed;
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        return json_decode($value, true);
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
                ['first_aid_audits rows scanned', $stats['total']],
                ['Skipped (null kit_type_id)', $stats['skipped_null_kit_type']],
                ['Skipped (null customer_location_id)', $stats['skipped_null_location']],
                ['New kit_instances created', $stats['instances_created']],
                ['Existing kit_instances reused', $stats['instances_existing']],
                ['kit_audits created', $stats['audits_created']],
                ['kit_audit_items created', $stats['items_created']],
                ['kit_audit_items defaulted to ok (unknown action)', $stats['items_action_defaulted']],
            ]
        );

        return self::SUCCESS;
    }
}
