@extends('pdf._layout', ['title' => 'AED Test #' . $record->id])

@section('content')
    <h2>Customer & site</h2>
    <table class="kv">
        <tr><td>Customer</td><td>{{ $record->contact?->name ?? '—' }}</td></tr>
        <tr><td>Location</td><td>{{ $record->location?->name ?? '—' }}</td></tr>
    </table>

    <h2>Test details</h2>
    <table class="kv">
        <tr><td>Tested on</td><td>{{ $record->tested_at?->format('d M Y') }}</td></tr>
        <tr><td>Tested by</td><td>{{ $record->tester?->name ?? '—' }}</td></tr>
        <tr><td>AED serial</td><td>{{ $record->aed_serial ?? '—' }}</td></tr>
        <tr>
            <td>Result</td>
            <td>
                @php $result = $record->result?->value; @endphp
                <span class="badge badge-{{ $result === 'pass' ? 'success' : ($result === 'fail' ? 'danger' : 'warning') }}">
                    {{ $record->result?->getLabel() ?? '—' }}
                </span>
            </td>
        </tr>
        <tr><td>Next test due</td><td>{{ $record->next_test_due?->format('d M Y') ?? '—' }}</td></tr>
    </table>

    <h2>Checklist</h2>
    <table class="list">
        <thead>
            <tr>
                <th>Item</th>
                <th class="center" style="width: 80px;">Passed</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach (($record->items ?? []) as $item)
                <tr>
                    <td>{{ $item['label'] ?? '' }}</td>
                    <td class="center">
                        <span class="badge badge-{{ ($item['passed'] ?? false) ? 'success' : 'danger' }}">
                            {{ ($item['passed'] ?? false) ? 'YES' : 'NO' }}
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
