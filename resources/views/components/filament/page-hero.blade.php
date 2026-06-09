@props([
    'label' => null,
    'title',
    'subtitle' => null,
])

<div class="page-hero">
    @if (filled($label))
        <p class="page-hero__brand">{{ $label }}</p>
    @endif
    <h1 class="page-hero__title">{{ $title }}</h1>
    <span class="page-hero__accent"></span>
    @if (filled($subtitle))
        <p class="page-hero__subtitle">{{ $subtitle }}</p>
    @endif
</div>
