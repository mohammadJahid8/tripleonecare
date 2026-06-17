<x-mail::message>
# FAK audit submitted

A first aid kit audit has been submitted at **{{ $instance?->customerLocation?->name ?? '—' }}**.

- **Kit type:** {{ $instance?->kitType?->name ?? '—' }}
- **Region:** {{ $instance?->region?->name ?? '—' }}
- **Serial:** {{ $instance?->serial ?? '—' }}
- **Audit date:** {{ $audit->audit_date?->format('d M Y') ?? '—' }}
- **Auditor:** {{ $audit->auditor?->name ?? '—' }}
- **Next audit due:** {{ $audit->next_audit_date?->format('d M Y') ?? '—' }}

**{{ $warehouseItems->count() }}** item(s) require warehouse replacement:

<x-mail::table>
| Item | Required | Order | To order |
|:-----|:--------:|:---------:|:--------:|
@foreach ($warehouseItems as $item)
| {{ $item->item_name }} | {{ $item->required_qty }} | {{ $item->qty_found }} | {{ $item->warehouse_qty }} |
@endforeach
</x-mail::table>

The full audit report is attached as a PDF. Open the warehouse replacement queue in the portal to mark items fulfilled.

Thanks,<br>
Triple One Care
</x-mail::message>
