<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta_description', $siteSetting?->meta_description ?: $siteSetting?->short_description ?: 'Engenharia de software sob medida para operações que precisam evoluir com clareza, consistência e tecnologia.')">
        <link rel="canonical" href="@yield('canonical', url()->current())">
        <meta property="og:title" content="@yield('og_title', $siteSetting?->og_title ?: trim($__env->yieldContent('title', $siteSetting?->meta_title ?: $siteSetting?->displayName() ?: config('app.name', 'Sigevetec'))))">
        <meta property="og:description" content="@yield('og_description', $siteSetting?->og_description ?: $siteSetting?->meta_description ?: $siteSetting?->short_description ?: 'Soluções digitais sob medida desenvolvidas pela SIGEVETEC.')">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:type" content="website">
        @if ($siteSetting?->og_image_path)
            <meta property="og:image" content="{{ asset('storage/'.$siteSetting->og_image_path) }}">
        @endif
        <meta name="twitter:card" content="{{ $siteSetting?->twitter_card ?: 'summary_large_image' }}">
        <meta name="twitter:title" content="@yield('og_title', $siteSetting?->og_title ?: trim($__env->yieldContent('title', $siteSetting?->meta_title ?: $siteSetting?->displayName() ?: config('app.name', 'Sigevetec'))))">
        <meta name="twitter:description" content="@yield('og_description', $siteSetting?->og_description ?: $siteSetting?->meta_description ?: $siteSetting?->short_description ?: 'Soluções digitais sob medida desenvolvidas pela SIGEVETEC.')">
        @if ($siteSetting?->og_image_path)
            <meta name="twitter:image" content="{{ asset('storage/'.$siteSetting->og_image_path) }}">
        @endif
        <meta name="robots" content="{{ ($siteSetting?->robots_index ?? true) ? 'index' : 'noindex' }},{{ ($siteSetting?->robots_follow ?? true) ? 'follow' : 'nofollow' }}">
        <meta name="theme-color" content="{{ $siteSetting?->brandColor('theme_color', '#071018') ?? '#071018' }}">

        <style>
            :root {
                --color-primary: {{ $siteSetting?->brandColor('primary_color', '#8b5cf6') ?? '#8b5cf6' }};
                --color-secondary: {{ $siteSetting?->brandColor('secondary_color', '#22d3ee') ?? '#22d3ee' }};
                --color-accent: {{ $siteSetting?->brandColor('accent_color', '#b8ef93') ?? '#b8ef93' }};
            }
        </style>

        @if ($siteSetting?->favicon_path)
            <link rel="icon" href="{{ asset('storage/'.$siteSetting->favicon_path) }}">
        @else
            <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
            <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        @endif
        @if ($siteSetting?->apple_touch_icon_path)
            <link rel="apple-touch-icon" href="{{ asset('storage/'.$siteSetting->apple_touch_icon_path) }}">
        @else
            <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        @endif

        <title>@yield('title', $siteSetting?->meta_title ?: $siteSetting?->displayName() ?: config('app.name', 'Sigevetec'))</title>

        @vite(['resources/css/public.css', 'resources/js/public.js'])
    </head>
    <body>
        <a class="skip-link" href="#main-content">Pular para o conteúdo</a>

        <div class="public-site">
            <div class="ambient ambient-violet" aria-hidden="true"></div>
            <div class="ambient ambient-cyan" aria-hidden="true"></div>
            <div class="ambient ambient-green" aria-hidden="true"></div>

            <x-public.header :site-setting="$siteSetting" />

            <main id="main-content">
                @yield('content')
            </main>

            <x-public.footer :site-setting="$siteSetting" :social-links="$siteSocialLinks" />
        </div>
    </body>
</html>