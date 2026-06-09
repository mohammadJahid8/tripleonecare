<?php

namespace App\Console\Commands\Accounts;

use App\Exports\ReimbursementBatchExport;
use App\Mail\ReimbursementBatchMail;
use App\Models\Reimbursement;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;

#[Signature('accounts:notify-reimbursements {--dry-run : Print what would be sent}')]
#[Description('Batch unsent reimbursements into one Excel export and email Accounts.')]
class NotifyReimbursementsBatchCommand extends Command
{
    public function handle(): int
    {
        $reimbursements = Reimbursement::query()
            ->with(['user.department'])
            ->whereNull('accounts_notified_at')
            ->where('status', '!=', 'rejected')
            ->orderBy('user_id')
            ->orderBy('expense_date')
            ->get();

        if ($reimbursements->isEmpty()) {
            $this->info('No reimbursements pending accounts notification.');

            return self::SUCCESS;
        }

        $count = $reimbursements->count();
        $totalAmount = (float) $reimbursements->sum('amount');
        $byEmployee = $reimbursements->groupBy(fn (Reimbursement $r) => $r->user?->name ?? 'Unknown');

        if ($this->option('dry-run')) {
            $this->info("DRY RUN — would notify Accounts of {$count} reimbursement(s) totalling \$".number_format($totalAmount, 2).':');
            foreach ($byEmployee as $name => $rows) {
                $sum = (float) $rows->sum('amount');
                $this->line("  {$name}: {$rows->count()} item(s), \$".number_format($sum, 2));
            }

            return self::SUCCESS;
        }

        $accountsEmail = notification_email('accounts');

        if ($accountsEmail === null) {
            $this->error('No accounts email configured. Set it in Settings → Notification Emails.');

            return self::FAILURE;
        }

        $now = Carbon::now();
        $filename = 'reimbursements-batch-'.$now->format('Y-m-d').'.xlsx';

        $xlsxBytes = ExcelFacade::raw(
            new ReimbursementBatchExport($reimbursements),
            Excel::XLSX,
        );

        $data = [
            'period_end' => $now,
            'total_count' => $count,
            'total_amount' => $totalAmount,
            'by_employee' => $byEmployee->map(fn ($rows) => [
                'count' => $rows->count(),
                'amount' => (float) $rows->sum('amount'),
            ])->all(),
        ];

        Mail::to($accountsEmail)->send(new ReimbursementBatchMail(
            mailSubject: 'Reimbursements summary — '.$now->format('d M Y').' ('.$count.' item'.($count === 1 ? '' : 's').')',
            data: $data,
            xlsxBytes: $xlsxBytes,
            xlsxFilename: $filename,
        ));

        DB::transaction(function () use ($reimbursements, $now): void {
            Reimbursement::query()
                ->whereIn('id', $reimbursements->pluck('id'))
                ->update(['accounts_notified_at' => $now]);
        });

        $this->info("Sent batch of {$count} reimbursement(s) to {$accountsEmail}.");

        return self::SUCCESS;
    }
}
