<x-mail::message>
# Vehicle Checksheet Submitted

A new vehicle check has been recorded.

- **Vehicle:** {{ $record->vehicle?->registration ?? '—' }} ({{ trim(($record->vehicle?->make ?? '') . ' ' . ($record->vehicle?->model ?? '')) }})
- **Checked by:** {{ $record->user?->name ?? '—' }}
- **Checked at:** {{ $record->checked_at?->format('d M Y') }}
- **Odometer:** {{ $record->odometer_km ?? '—' }} km

The full report is attached as PDF.

Thanks,<br>
Triple One Care
</x-mail::message>
