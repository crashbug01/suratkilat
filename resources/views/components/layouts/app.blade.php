@props([
    'title' => null,
    'description' => null,
    'robots' => null,
    'ogType' => 'website',
])
@php
    $siteName = config('site.name');
    $pageTitle = $title ?: $siteName;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="suratkilat">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($robots)
        <meta name="robots" content="{{ $robots }}">
    @endif
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph dan Twitter Card (tanpa gambar; kartu ringkas). Gambar 1200x630 ditambahkan di Sprint berikutnya. --}}
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    @if ($description)
        <meta property="og:description" content="{{ $description }}">
    @endif
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    @if ($description)
        <meta name="twitter:description" content="{{ $description }}">
    @endif

    <meta name="theme-color" content="#1b4965">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="flex min-h-screen flex-col bg-base-100 text-base-content antialiased">
    <a href="#konten" class="sr-only z-50 rounded bg-base-100 px-4 py-2 focus:not-sr-only focus:absolute focus:left-2 focus:top-2">
        Lewati ke konten
    </a>

    <x-site-header />

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <x-site-footer />

    <x-cookie-banner />
</body>
</html>
