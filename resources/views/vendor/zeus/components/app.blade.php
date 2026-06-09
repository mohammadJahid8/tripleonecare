@php
    use App\Models\Setting;

    $brandName = Setting::get('site_name', config('app.name', 'Triple One Care'));
    $logoPath = Setting::get('site_logo');
    $logoUrl = $logoPath ? asset('storage/'.$logoPath) : asset('images/triple_one_care_130px.png');
    $faviconPath = Setting::get('site_favicon');
    $faviconUrl = $faviconPath ? asset('storage/'.$faviconPath) : $logoUrl;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ __('filament-panels::layout.direction') ?? 'ltr' }}" class="antialiased filament js-focus-visible">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="application-name" content="{{ $brandName }}">
    <title>{{ $brandName }}</title>
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">

    @livewireStyles
    @filamentStyles
    @stack('styles')

    <link rel="stylesheet" href="{{ asset('vendor/zeus/frontend.css') }}">

    <style>
        [x-cloak] {display: none !important;}
    </style>
</head>
<body class="font-sans antialiased bg-gray-50 text-gray-900 dark:text-gray-100 dark:bg-gray-900">

<header x-data="{ open: false }" class="bg-white dark:bg-black px-4 border-b border-gray-100 dark:border-gray-800">
    <div class="container mx-auto">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="flex-shrink-0 flex items-center">
                    <a class="flex gap-3 items-center group" href="{{ url('/') }}">
                        <img class="h-8 w-auto" src="{{ $logoUrl }}" alt="{{ $brandName }}">
                        <span class="font-semibold text-gray-700 dark:text-gray-100">{{ $brandName }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<header class="bg-gray-100 dark:bg-gray-800">
    <div class="container mx-auto py-2 px-3">
        <div class="flex justify-between items-center">
            <div class="w-full">
                @if(isset($breadcrumbs))
                    <nav class="text-gray-400 font-bold my-1" aria-label="Breadcrumb">
                        <ol class="list-none p-0 inline-flex">
                            {{ $breadcrumbs }}
                        </ol>
                    </nav>
                @endif
                @if(isset($header))
                    <div class="font-semibold text-xl text-gray-700 dark:text-gray-100">
                        {{ $header }}
                    </div>
                @endif
            </div>
            <span class="bolt-loading animate-pulse"></span>
        </div>
    </div>
</header>

<div class="container mx-auto my-6">
    {{ $slot }}
</div>

<footer class="bg-gray-100 dark:bg-gray-800 p-6 text-center font-light text-gray-500 dark:text-gray-400">
    &copy; {{ date('Y') }} {{ $brandName }}
</footer>

@livewireScripts
@filamentScripts
@livewire('notifications')
@stack('scripts')

<script>
    const theme = localStorage.getItem('theme')

    if ((theme === 'dark') || (! theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark')
    }
</script>

</body>
</html>
