<x-mail::message>
# AED consumables expiring soon

The following AED consumables are expiring within **{{ $days }} days** and have not been replaced:

<x-mail::table>
| Kind | Device serial | Location | Consumable serial | Expiry |
|:-----|:--------------|:---------|:------------------|:-------|
@foreach ($items as $item)
| {{ ucfirst((string) $item->kind) }} | {{ $item->device->serial ?? '—' }} | {{ $item->device->customerLocation?->name ?? '—' }} | {{ $item->serial ?? '—' }} | {{ $item->expiry_date->format('d M Y') }} |
@endforeach
</x-mail::table>

Please arrange replacement before the expiry date.

Thanks,<br>
Triple One Care
</x-mail::message>
