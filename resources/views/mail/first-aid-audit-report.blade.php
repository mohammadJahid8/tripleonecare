<x-mail::message>
# First Aid Audit report

A new First Aid Kit Audit has been recorded:

- **Customer:** {{ $record->contact?->name ?? '—' }}
- **Location:** {{ $record->location?->name ?? '—' }}
- **Kit:** {{ $record->kitType?->name ?? '—' }}
- **Auditor:** {{ $record->auditor?->name ?? '—' }}
- **Audit date:** {{ $record->audited_at?->format('d M Y') }}
- **Next audit due:** {{ $record->next_audit_due?->format('d M Y') ?? '—' }}

The full report is attached as PDF.

Thanks,<br>
Triple One Care
</x-mail::message>
