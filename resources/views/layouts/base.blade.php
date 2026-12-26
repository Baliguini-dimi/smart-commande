<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#8E1538">
    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
    @hasSection('description')<meta name="description" content="@yield('description')">@endif
    @if(config('app.demo'))<meta name="robots" content="noindex">@endif
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/brand/icon-192.png">
    <link rel="manifest" href="/@yield('manifest', 'manifest.webmanifest')">
    @stack('head')
    @vite(array_merge(['resources/css/app.css', 'resources/js/app.js'], $scripts ?? []))
</head>
<body class="@yield('body-class')">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:bg-banane focus:px-4 focus:py-2">Aller au contenu</a>
    @yield('body')
</body>
</html>
