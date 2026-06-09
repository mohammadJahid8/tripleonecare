<?php

namespace App\Exports;

use App\Models\Reimbursement;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReimbursementBatchExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, Reimbursement>  $reimbursements
     */
    public function __construct(
        protected Collection $reimbursements,
    ) {}

    public function title(): string
    {
        return 'Reimbursements';
    }

    public function collection(): Collection
    {
        return $this->reimbursements;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Employee',
            'Department',
            'Expense date',
            'Amount (NZD)',
            'Status',
            'Reason',
            'Submitted at',
            'Receipt',
        ];
    }

    /**
     * @return array<int, string|float|null>
     */
    public function map($row): array
    {
        /** @var Reimbursement $row */
        return [
            $row->user?->name ?? '—',
            $row->department_snapshot ?? '—',
            $row->expense_date?->format('Y-m-d') ?? '—',
            (float) $row->amount,
            $row->status?->getLabel() ?? (string) $row->status,
            $row->reason,
            $row->created_at?->format('Y-m-d H:i') ?? '—',
            $row->receipt_path ? asset('storage/'.$row->receipt_path) : '—',
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '2A2769']],
            ],
        ];
    }
}
