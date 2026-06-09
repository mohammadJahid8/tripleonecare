<x-filament-panels::page>
    @php
        $docs = $this->getDocuments();
        $byCategory = $docs->groupBy('category');
        $categories = \App\Models\CandidateDocumentHr::CATEGORIES;
    @endphp

    @if ($docs->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-10 text-center text-gray-500 dark:border-gray-700 dark:bg-gray-900">
            You haven't uploaded any documents yet. Use the "Upload document" button above to get started.
        </div>
    @else
        <div class="space-y-6">
            @foreach ($categories as $key => $label)
                @php $items = $byCategory->get($key, collect()); @endphp
                @if ($items->count())
                    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="border-b border-gray-200 px-6 py-3 dark:border-gray-700">
                            <h3 class="font-semibold">{{ $label }}</h3>
                        </div>
                        <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($items as $doc)
                                <li class="flex items-center justify-between px-6 py-4">
                                    <div>
                                        <div class="font-medium">{{ $doc->name }}</div>
                                        @if ($doc->type)
                                            <div class="text-sm text-gray-500">{{ $doc->type }}</div>
                                        @endif
                                        <div class="mt-1 text-xs text-gray-500">
                                            Uploaded {{ $doc->created_at->diffForHumans() }}
                                            @if ($doc->expires_at)
                                                · Expires {{ $doc->expires_at->format('d M Y') }}
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        @php
                                            $statusClass = match ($doc->status) {
                                                'approved' => 'bg-green-100 text-green-800',
                                                'rejected' => 'bg-rose-100 text-rose-800',
                                                default => 'bg-amber-100 text-amber-800',
                                            };
                                        @endphp
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusClass }}">{{ ucfirst($doc->status ?? 'pending') }}</span>
                                        <a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" class="text-sm text-primary-600 hover:underline">View</a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
