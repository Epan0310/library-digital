<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Auth - Library Digital' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>

<body class="min-h-screen bg-zinc-50 dark:bg-zinc-950 flex flex-col justify-center items-center p-6">
    <div class="w-full max-w-md space-y-6">
        {{-- Logo Header --}}
        <div class="flex flex-col items-center gap-2 text-center">
            <div
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-900 text-white dark:bg-white dark:text-zinc-900 font-bold text-base shadow-sm">
                LD
            </div>
            <span class="font-semibold text-lg text-zinc-900 dark:text-white tracking-tight">Library Digital</span>
        </div>

        {{-- Card Konten Login / Register --}}
        <div
            class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-sm p-6 sm:p-8">
            {{ $slot }}
        </div>
    </div>

    @fluxScripts
</body>

</html>