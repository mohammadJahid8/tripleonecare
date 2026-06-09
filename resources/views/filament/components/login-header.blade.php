@php
    $panelId = \Filament\Facades\Filament::getCurrentOrDefaultPanel()?->getId();

    $tagline = match ($panelId) {
        'hr' => 'HR Portal',
        'student' => 'Student Portal',
        'candidate' => 'Candidate Portal',
        default => null,
    };
@endphp

<div class="-mt-4 mb-6 text-center">
    <div class="mx-auto h-1.5 w-24 rounded-full" style="background-color: #f9c81d;"></div>
    @if (filled($tagline))
        <h2 class="mt-4 text-base font-semibold tracking-wide" style="color: #2a2769;">
            {{ $tagline }}
        </h2>
    @endif
    <p class="mt-1 text-xs uppercase tracking-[0.18em] text-gray-500">
        Triple One Care
    </p>
</div>
