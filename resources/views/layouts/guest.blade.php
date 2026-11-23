<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'KuCena') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-zinc-200 antialiased bg-zinc-950">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
            <div class="flex items-center gap-3">
                <a href="/" class="flex items-center gap-2">
                    <x-application-logo class="w-12 h-12 fill-emerald-400" />
                    <span class="text-2xl font-semibold text-white">{{ config('app.name', 'KuCena') }}</span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-zinc-900 border border-zinc-800 shadow-xl overflow-hidden sm:rounded-xl sm:shadow-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
