<x-filament-panels::page>
    @php $items = $this->getPolicies(); @endphp

    @if ($items->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-10 text-center text-gray-500">
            No policies have been published yet.
        </div>
    @else
        <div class="space-y-4">
            @foreach ($items as $item)
                @php
                    $p = $item['policy'];
                    $ack = $item['acknowledged_at'];
                @endphp
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold">{{ $p->title }}</h3>
                            @if ($p->source)
                                <p class="mt-1 text-xs text-gray-500">Source: {{ $p->source }}</p>
                            @endif
                        </div>
                        @if ($ack)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-800">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                Acknowledged · {{ $ack->format('d M Y') }}
                            </span>
                        @endif
                    </div>

                    <div class="prose prose-sm mt-4 max-w-none dark:prose-invert">
                        {!! $p->content !!}
                    </div>

                    @if (! $ack)
                        <div class="mt-4 flex items-center justify-end">
                            <button
                                type="button"
                                wire:click="acknowledge({{ $p->id }})"
                                class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700"
                            >
                                I have read and understood
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
