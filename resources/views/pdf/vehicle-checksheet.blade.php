@extends('pdf._layout', ['title' => 'Vehicle Checksheet #' . $record->id])

@section('content')
    <h2>Vehicle</h2>
    <table class="kv">
        <tr><td>Registration</td><td>{{ $record->vehicle?->registration ?? '—' }}</td></tr>
        <tr><td>Make / model</td><td>{{ trim(($record->vehicle?->make ?? '') . ' ' . ($record->vehicle?->model ?? '')) ?: '—' }}</td></tr>
        <tr><td>Checked by</td><td>{{ $record->user?->name ?? '—' }}</td></tr>
        <tr><td>Checked at</td><td>{{ $record->checked_at?->format('d M Y') }}</td></tr>
        <tr><td>Odometer (km)</td><td>{{ $record->odometer_km ?? '—' }}</td></tr>
    </table>

    <h2>Checklist</h2>
    <table class="list">
        <thead>
            <tr>
                <th>Item</th>
                <th class="center" style="width: 80px;">Status</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach (($record->items ?? []) as $item)
                <tr>
                    <td>{{ $item['label'] ?? '' }}</td>
                    <td class="center">
                        @php $ok = $item['passed'] ?? null; @endphp
                        <span class="badge badge-{{ $ok === true ? 'success' : ($ok === false ? 'danger' : 'gray') }}">
                            {{ $ok === true ? 'OK' : ($ok === false ? 'FAULT' : '—') }}
                        </span>
                    </td>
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
