<?php

namespace App\Console\Commands\Aed;

use App\Models\AedConsumable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('aed:expiry-alerts {--days=30 : Days ahead to alert on} {--dry-run : Print what would be sent}')]
#[Description('Alert admin to AED consumables expiring within N days.')]
class ExpiryAlertsCommand extends Command
{
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = Carbon::now()->addDays($days)->toDateString();

        $items = AedConsumable::current()
            ->where('expiry_date', '<=', $cutoff)
            ->with(['device.customerLocation'])
            ->orderBy('expiry_date')
            ->get();

        if ($items->isEmpty()) {
            $this->info('No consumables expiring within '.$days.' days.');

            return self::SUCCESS;
        }

        $this->info("{$items->count()} consumable(s) expiring within {$days} days:");
        foreach ($items as $item) {
            $this->line(sprintf(
                '  - Device %s | %s | serial %s | expires %s',
                $item->device->serial,
                $item->kind,
                $item->serial ?? '(no serial)',
                $item->expiry_date->toDateString(),
            ));
        }

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        report_mail(
            'admin',
            subject: "AED consumables expiring within {$days} days ({$items->count()})",
            view: 'mail.aed.expiry-alerts',
            data: ['items' => $items, 'days' => $days],
        );

        $this->info('Alert email sent.');

        return self::SUCCESS;
    }
}
