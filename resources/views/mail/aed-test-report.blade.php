<x-mail::message>
# AED Test report

A new AED Test has been recorded:

- **Customer:** {{ $record->contact?->name ?? '—' }}
- **Location:** {{ $record->location?->name ?? '—' }}
- **Tested on:** {{ $record->tested_at?->format('d M Y') }}
- **Result:** {{ $record->result?->getLabel() ?? '—' }}
- **Tested by:** {{ $record->tester?->name ?? '—' }}
- **Next test due:** {{ $record->next_test_due?->format('d M Y') ?? '—' }}

The full report is attached as PDF.

Thanks,<br>
Triple One Care
</x-mail::message>
