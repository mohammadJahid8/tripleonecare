@extends('pdf._layout', ['title' => 'AED weekly summary — ' . $period_start->format('d M Y') . ' to ' . $period_end->format('d M Y')])

@section('content')
    <h2>Period</h2>
    <table class="kv">
        <tr><td>From</td><td>{{ $period_start->format('d M Y') }}</td></tr>
        <tr><td>To</td><td>{{ $period_end->format('d M Y') }}</td></tr>
    </table>

    <h2>Fleet snapshot</h2>
    <table class="kv">
        <tr><td>Total devices</td><td>{{ $total_devices }}</td></tr>
        <tr>
            <td>Devices overdue for audit</td>
            <td>
                <span class="badge badge-{{ $devices_overdue > 0 ? 'danger' : 'success' }}">
                    {{ $devices_overdue }}
                </span>
            </td>
        </tr>
        <tr>
            <td>Consumables expiring within 30 days</td>
            <td>
                <span class="badge badge-{{ $consumables_expiring_soon > 0 ? 'warning' : 'success' }}">
                    {{ $consumables_expiring_soon }}
                </span>
            </td>
        </tr>
    </table>

    <h2>Audit activity in period</h2>
    <table class="kv">
        <tr><td>Audits completed</td><td>{{ $audits_in_period }}</td></tr>
        <tr>
            <td>Audits failed (Joules test)</td>
            <td>
                <span class="badge badge-{{ $audits_failed_in_period > 0 ? 'danger' : 'success' }}">
                    {{ $audits_failed_in_period }}
                </span>
            </td>
        </tr>
    </table>
@endsection
