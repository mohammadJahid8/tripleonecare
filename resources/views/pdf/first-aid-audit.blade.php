@extends('pdf._layout', ['title' => 'First Aid Audit #' . $record->id])

@section('content')
    @php
        $kit = $record->kitType;
        $isNumeric = $kit?->mode === 'numeric';
    @endphp

    <h2>Customer & site</h2>
    <table class="kv">
        <tr><td>Customer</td><td>{{ $record->contact?->name ?? '—' }}</td></tr>
        <tr><td>Location</td><td>{{ $record->location?->name ?? '—' }}</td></tr>
    </table>

    <h2>Audit details</h2>
    <table class="kv">
        <tr><td>Kit</td><td>{{ $kit?->name ?? '—' }}</td></tr>
        <tr><td>Auditor</td><td>{{ $record->auditor?->name ?? '—' }}</td></tr>
        <tr><td>Audit date</td><td>{{ $record->audited_at?->format('d M Y') }}</td></tr>
        <tr><td>Time</td><td>{{ $record->time_started }} – {{ $record->time_finished }}</td></tr>
        <tr><td>Frequency</td><td>{{ $record->audit_frequency_months ? $record->audit_frequency_months . ' months' : '—' }}</td></tr>
        <tr><td>Next audit due</td><td>{{ $record->next_audit_due?->format('d M Y') ?? '—' }}</td></tr>
    </table>

    <h2>Items checklist</h2>
    <table class="list">
        <thead>
            <tr>
                <th>Item</th>
                @if ($isNumeric)
                    <th class="center" style="width: 70px;">Suggested</th>
                    <th class="center" style="width: 70px;">In kit</th>
                    <th class="center" style="width: 70px;">Ordered</th>
                @else
                    <th class="center" style="width: 70px;">Required</th>
                    <th class="center" style="width: 70px;">Replaced</th>
                    <th class="center" style="width: 70px;">Order</th>
                @endif
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach (($record->items ?? []) as $item)
                <tr>
                    <td>{{ $item['item'] ?? '' }}</td>
                    @if ($isNumeric)
                        <td class="center">{{ $item['sug'] ?? '' }}</td>
                        <td class="center">{{ $item['in'] ?? '' }}</td>
                        <td class="center">{{ $item['ord'] ?? '' }}</td>
                    @else
                        <td class="center">{{ $item['qty'] ?? '' }}</td>
                        <td class="center">
                            <span class="badge badge-{{ ($item['re'] ?? false) ? 'success' : 'gray' }}">
                                {{ ($item['re'] ?? false) ? 'YES' : '—' }}
                            </span>
                        </td>
                        <td class="center">
                            <span class="badge badge-{{ ($item['tb'] ?? false) ? 'warning' : 'gray' }}">
                                {{ ($item['tb'] ?? false) ? 'ORDER' : '—' }}
                            </span>
                        </td>
                    @endif
                    <td>{{ $item['notes'] ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (! empty($record->notes))
        <h2>Notes</h2>
        <p>{{ $record->notes }}</p>
    @endif

    @if (! empty($record->photos))
        <h2>Photos</h2>
        <div class="photos">
            @foreach ($record->photos as $photo)
                @php $path = storage_path('app/public/' . $photo); @endphp
                @if (file_exists($path))
                    <img src="{{ $path }}" alt="Photo">
                @endif
            @endforeach
        </div>
    @endif
@endsection
