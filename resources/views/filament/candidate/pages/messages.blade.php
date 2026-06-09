<x-filament-panels::page>
    @php
        $candidate = auth()->user()?->candidate;
        $messages = $this->conversation;
        $contact = $this->getContact();
    @endphp

    @if (! $candidate)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Preview mode — your account isn't linked to a candidate, so the message form is hidden.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="border-b border-gray-200 px-6 py-3 dark:border-gray-700">
                    <h3 class="font-semibold">Conversation</h3>
                </div>
                <div class="space-y-3 px-6 py-4 max-h-[500px] overflow-y-auto">
                    @forelse ($messages as $message)
                        <div class="flex {{ $message->is_from_candidate ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-md {{ $message->is_from_candidate ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-100' }} rounded-2xl px-4 py-2">
                                <div class="whitespace-pre-wrap text-sm">{{ $message->body }}</div>
                                <div class="mt-1 text-xs opacity-70">
                                    {{ $message->sender?->name ?? 'System' }} · {{ $message->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-gray-500 py-8">No messages yet.</div>
                    @endforelse
                </div>
            </div>

            @if ($candidate)
                <form wire:submit="send" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    {{ $this->form }}
                    <div class="mt-4 flex justify-end">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:opacity-50"
                        >
                            Send
                        </button>
                    </div>
                </form>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <h3 class="text-sm font-medium text-gray-500">Your contact</h3>
            @if ($contact)
                <div class="mt-2 font-semibold">{{ $contact->name }}</div>
                <div class="text-sm text-gray-500">{{ $contact->title ?? 'Recruiter' }}</div>
                <a href="mailto:{{ $contact->email }}" class="mt-2 block text-sm text-primary-600 hover:underline">{{ $contact->email }}</a>
            @else
                <div class="mt-2 text-sm text-gray-500">You haven't been assigned a contact yet.</div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
