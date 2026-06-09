<x-mail::message>
# AED weekly summary

**Period:** {{ $period_start->format('d M Y') }} – {{ $period_end->format('d M Y') }}

- **Total devices:** {{ $total_devices }}
- **Audits completed in period:** {{ $audits_in_period }}
- **Audits failed (Joules test):** {{ $audits_failed_in_period }}
- **Devices overdue for audit:** {{ $devices_overdue }}
- **Consumables expiring within 30 days:** {{ $consumables_expiring_soon }}

The full weekly summary is attached as a PDF.

Thanks,<br>
Triple One Care
</x-mail::message>
