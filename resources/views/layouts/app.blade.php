<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        {{-- resources/js/app.js pede a localização ao abrir e envia para cá. --}}
        <meta name="location-endpoint" content="{{ route('locations.store') }}">
    @endauth
    <meta name="theme-color" content="#0061a4">

    <title>{{ config('app.name', 'UniFocus') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo-unifocus.png') }}">
    @include('layouts.partials.pwa')

    {{-- Aplica o tema antes da primeira pintura, evitando flash de cor errada. --}}
    <script>
        (function () {
            var theme = 'light';
            try {
                theme = localStorage.getItem('unifocus_theme')
                    || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            } catch (e) {}
            document.documentElement.dataset.theme = theme;
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen">
    @php($isDashboard = request()->routeIs('dashboard'))

    {{-- Header fixo apenas no Mobile das páginas internas --}}
    @include('layouts.partials.header')

    <div @class([
        'w-full md:flex md:min-h-screen',
        'max-md:px-gutter max-md:mt-[calc(84px+env(safe-area-inset-top,0px))] max-md:mb-[calc(84px+env(safe-area-inset-bottom,0px))]' => ! $isDashboard,
    ])>
        @include('layouts.partials.sidebar')

        @if ($isDashboard)
            <main class="flex min-w-0 flex-1 flex-col">
                <div class="md:hidden">
                    <x-ui.flash />
                </div>

                {{ $slot }}
            </main>
        @else
            <main class="desktop-canvas flex min-w-0 flex-1 flex-col md:px-7 md:py-6 lg:px-10">
                <div class="mx-auto flex w-full max-w-[1160px] flex-col gap-md">
                    @include('layouts.partials.desktop-topbar', ['hideProfile' => false])

                    @isset($header)
                        <header class="flex items-center justify-between">
                            {{ $header }}
                        </header>
                    @endisset

                    <x-ui.flash />

                    {{ $slot }}
                </div>
            </main>
        @endif
    </div>

    @include('layouts.partials.bottom-nav')

    @auth
        <x-location-feedback-modal />

        @if (auth()->user()->notifications_prompted_at === null)
            @php($pushConfig = \App\Support\WebPush\PushConfig::forRequest(request()))
            @if ($pushConfig['publicKey'])
                @include('layouts.partials.notification-onboarding')
            @endif
        @endif
    @endauth
</body>

</html>
