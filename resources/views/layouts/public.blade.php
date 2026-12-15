<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Library Digital — Katalog Koleksi Buku' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>

<body class="min-h-screen flex flex-col bg-zinc-50/50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased">
    {{-- Top Navbar Minimalis --}}
    <header class="sticky top-0 z-40 border-b border-zinc-200/80 dark:border-zinc-800/80 bg-white/90 dark:bg-zinc-950/90 backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 group">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold text-xs tracking-wider transition group-hover:scale-105">
                    LD
                </div>
                <div class="flex flex-col">
                    <span class="font-semibold text-sm tracking-tight leading-none">Library Digital</span>
                    <span class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5">Katalog & Referensi</span>
                </div>
            </a>

            <div class="flex items-center gap-2">
                <flux:button
                    variant="ghost"
                    size="sm"
                    icon="sun"
                    x-data
                    x-on:click="$flux.appearance = $flux.appearance === 'dark' ? 'light' : 'dark'"
                    title="Ganti Tema"
                />
            </div>
        </div>
    </header>

    {{-- Konten Utama --}}
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-10">
        {{ $slot }}
    </main>

    {{-- Footer Bersih + Akses Portal Petugas --}}
    <footer class="border-t border-zinc-200/80 dark:border-zinc-800/80 bg-white dark:bg-zinc-950 py-8 mt-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-zinc-500 dark:text-zinc-400">
            <div class="flex items-center gap-2">
                <span class="font-medium text-zinc-700 dark:text-zinc-300">Library Digital</span>
                <span>•</span>
                <span>© {{ date('Y') }} Hak Cipta Dilindungi</span>
            </div>

            <div class="flex items-center gap-4">
                @auth
                    <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center gap-1.5 font-medium text-zinc-700 dark:text-zinc-300 hover:text-zinc-900 dark:hover:text-white transition">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Panel Petugas ({{ auth()->user()->name }}) →
                    </a>
                @else
                    <a href="{{ route('login') }}" wire:navigate class="hover:text-zinc-900 dark:hover:text-white transition">
                        Akses Petugas →
                    </a>
                @endauth
            </div>
        </div>
    </footer>

    @fluxScripts
</body>

</html>