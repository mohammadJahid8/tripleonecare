@extends('pdf._layout', ['title' => 'Equipment Checkout Sheet #' . $assignment->id])

@section('content')
    <h2>Equipment</h2>
    <table class="kv">
        <tr><td>Serial</td><td>{{ $assignment->equipment?->serial_number ?? '—' }}</td></tr>
        <tr><td>Type</td><td>{{ $assignment->equipment?->type ?? '—' }}</td></tr>
        <tr><td>Holder</td><td>{{ $assignment->user?->name ?? '—' }}</td></tr>
        <tr><td>Checked out at</td><td>{{ $assignment->checked_out_at?->format('d M Y H:i') }}</td></tr>
        <tr><td>Condition on checkout</td>
            <td>
                <span class="badge badge-gray">{{ ucfirst($assignment->condition_on_checkout ?? '—') }}</span>
            </td>
        </tr>
    </table>

    @if (! empty($assignment->photos_checkout))
        <h2>Checkout photos</h2>
        <div class="photos">
            @foreach ($assignment->photos_checkout as $photo)
                @php $path = storage_path('app/public/' . $photo); @endphp
                @if (file_exists($path))
                    <img src="{{ $path }}" alt="Checkout photo">
                @endif
            @endforeach
        </div>
    @endif

    <h2>Signatures</h2>
    <table class="kv">
        <tr><td>Issuer signature</td><td style="border-bottom: 1px solid #1f2937; height: 30px;"></td></tr>
        <tr><td>Receiver signature</td><td style="border-bottom: 1px solid #1f2937; height: 30px;"></td></tr>
        <tr><td>Date</td><td style="border-bottom: 1px solid #1f2937; height: 24px;"></td></tr>
    </table>

    <h2>Return</h2>
    @if ($assignment->returned_at)
        <table class="kv">
            <tr><td>Returned at</td><td>{{ $assignment->returned_at->format('d M Y H:i') }}</td></tr>
            <tr><td>Condition on return</td>
                <td>
                    <span class="badge badge-gray">{{ ucfirst($assignment->condition_on_return ?? '—') }}</span>
                </td>
            </tr>
        </table>

        @if (! empty($assignment->photos_return))
            <div class="photos">
                @foreach ($assignment->photos_return as $photo)
                    @php $path = storage_path('app/public/' . $photo); @endphp
                    @if (file_exists($path))
                        <img src="{{ $path }}" alt="Return photo">
                    @endif
                @endforeach
            </div>
        @endif
    @else
        <table class="kv">
            <tr><td>Returned at</td><td style="border-bottom: 1px solid #1f2937; height: 24px;"></td></tr>
            <tr><td>Condition on return</td><td style="border-bottom: 1px solid #1f2937; height: 24px;"></td></tr>
            <tr><td>Receiver signature</td><td style="border-bottom: 1px solid #1f2937; height: 30px;"></td></tr>
        </table>
    @endif

    @if (! empty($assignment->notes))
        <h2>Notes</h2>
        <p>{{ $assignment->notes }}</p>
    @endif
@endsection
