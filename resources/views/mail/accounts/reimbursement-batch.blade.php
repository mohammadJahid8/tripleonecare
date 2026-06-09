<x-mail::message>
# Reimbursements summary — {{ $period_end->format('d M Y') }}

A new batch of **{{ $total_count }}** reimbursement{{ $total_count === 1 ? '' : 's' }} is ready for processing, totalling **${{ number_format($total_amount, 2) }}**.

The full breakdown is attached as an Excel file (one row per reimbursement, grouped by employee).

## Per-employee totals

<x-mail::table>
| Employee | Items | Amount |
| :------- | :---: | -----: |
@foreach ($by_employee as $name => $stats)
| {{ $name }} | {{ $stats['count'] }} | ${{ number_format($stats['amount'], 2) }} |
@endforeach
</x-mail::table>

Reimbursements not included in this batch are either rejected or were already notified earlier.

Thanks,<br>
Triple One Care
</x-mail::message>
