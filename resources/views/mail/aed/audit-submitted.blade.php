<x-mail::message>
# AED audit submitted

A new AED audit has been submitted:

- **Device serial:** {{ $device->serial ?? '—' }}
- **Manufacturer / model:** {{ $device->manufacturer ?? '—' }} / {{ $device->model ?? '—' }}
- **Customer location:** {{ $device->customerLocation?->name ?? '—' }}
- **Region:** {{ $device->region?->name ?? '—' }}
- **Audit date:** {{ $audit->audit_date?->format('d M Y') ?? '—' }}
- **Joules test result:** {{ $audit->joules_test_result ?? '—' }}
- **Next audit due:** {{ $audit->next_audit_date?->format('d M Y') ?? '—' }}
- **Auditor:** {{ $audit->auditor?->name ?? '—' }}

@php($needsReplacement = $needsReplacement ?? [])
@if (count($needsReplacement) > 0)
## ⚠ Needs replacement (expired or within 30 days)

@foreach ($needsReplacement as $item)
- **{{ $item['label'] }}**@if (! empty($item['serial'])) — lot/serial {{ $item['serial'] }}@endif @if ($item['expiry']) — expires {{ $item['expiry']->format('d M Y') }}@endif
@endforeach

These have been added to the AED consumables replacement queue.
@endif

The full audit report is attached as a PDF.

Thanks,<br>
Triple One Care
</x-mail::message>
