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

The full audit report is attached as a PDF.

Thanks,<br>
Triple One Care
</x-mail::message>
