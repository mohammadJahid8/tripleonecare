<x-filament-panels::page>
    @php
        $candidate = $this->getCandidate();
        $steps = $this->getSteps();
        $percent = $this->getCompletionPercent();
        $next = $this->getNextStep();
        $contact = $this->getAssignedContact();
    @endphp

    @if (! $candidate)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-amber-900">
            Your candidate profile isn't set up yet. Please contact your recruiter.
        </div>
    @else
        <div class="grid gap-6 md:grid-cols-3">
            <div class="md:col-span-2 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold">Your onboarding progress</h2>
                        <p class="text-sm text-gray-500">{{ $steps->where('status', 'completed')->count() }} of {{ $steps->count() }} steps completed</p>
                    </div>
                    <div class="text-3xl font-semibold text-primary-600">{{ $percent }}%</div>
                </div>
                <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                    <div class="h-full rounded-full bg-primary-500 transition-all" style="width: {{ $percent }}%"></div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-sm font-medium text-gray-500">Your contact</h3>
                @if ($contact)
                    <div class="mt-2 font-semibold">{{ $contact->name }}</div>
                    <div class="text-sm text-gray-500">{{ $contact->title ?? 'Recruiter' }}</div>
                    <a href="mailto:{{ $contact->email }}" class="mt-2 block text-sm text-primary-600 hover:underline">{{ $contact->email }}</a>
                @else
                    <div class="mt-2 text-sm text-gray-500">Not yet assigned</div>
                @endif
            </div>
        </div>

        @if ($next)
            <div class="mt-6 rounded-xl border border-primary-200 bg-primary-50 p-6 dark:border-primary-900 dark:bg-primary-950">
                <div class="text-sm font-medium text-primary-700 dark:text-primary-300">Next step</div>
                <div class="mt-1 text-lg font-semibold">{{ $next['step']->name }}</div>
                @if ($next['step']->description)
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $next['step']->description }}</p>
                @endif
                @if ($next['due_date'])
                    <div class="mt-2 text-sm">
                        Due: <span class="font-medium">{{ $next['due_date']->format('d M Y') }}</span>
                    </div>
                @endif
            </div>
        @endif

        <div class="mt-6 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                <h3 class="font-semibold">All steps</h3>
            </div>
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($steps as $s)
                    <li class="flex items-start gap-4 px-6 py-4">
                        <div class="mt-0.5">
                            @if ($s['status'] === 'completed')
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-100 text-green-700">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                </div>
                            @elseif ($s['status'] === 'in_progress')
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-blue-700">
                                    <svg class="h-5 w-5 animate-pulse" fill="currentColor" viewBox="0 0 20 20"><circle cx="10" cy="10" r="4"/></svg>
                                </div>
                            @elseif ($s['status'] === 'overdue')
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-rose-100 text-rose-700">!</div>
                            @else
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke-width="2"/></svg>
                                </div>
                            @endif
                        </div>
                        <div class="flex-1">
                            <div class="font-medium">{{ $s['step']->name }}</div>
                            @if ($s['step']->description)
                                <p class="text-sm text-gray-500">{{ $s['step']->description }}</p>
                            @endif
                            <div class="mt-1 flex gap-3 text-xs text-gray-500">
                                @if ($s['step']->responsible_role)
                                    <span>Responsible: {{ ucwords(str_replace('_', ' ', $s['step']->responsible_role)) }}</span>
                                @endif
                                @if ($s['due_date'])
                                    <span class="{{ $s['status'] === 'overdue' ? 'text-rose-600 font-medium' : '' }}">
                                        Due: {{ $s['due_date']->format('d M') }}
                                    </span>
                                @endif
                                @if ($s['completed_at'])
                                    <span class="text-green-700">Completed {{ $s['completed_at']->diffForHumans() }}</span>
                                @endif
                            </div>
                        </div>
                        <div>
                            @php
                                $labels = [
                                    'completed' => ['Completed', 'bg-green-100 text-green-800'],
                                    'in_progress' => ['In Progress', 'bg-blue-100 text-blue-800'],
                                    'overdue' => ['Overdue', 'bg-rose-100 text-rose-800'],
                                    'not_started' => ['Not started', 'bg-gray-100 text-gray-600'],
                                ];
                                [$label, $classes] = $labels[$s['status']] ?? $labels['not_started'];
                            @endphp
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $classes }}">{{ $label }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</x-filament-panels::page>
