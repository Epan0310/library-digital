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
    {{-- Top Navbar --}}
    <header
        class="sticky top-0 z-40 border-b border-zinc-200/80 dark:border-zinc-800/80 bg-white/90 dark:bg-zinc-950/90 backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            {{-- Brand Logo --}}
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 group">
                <div
                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold text-xs tracking-wider transition group-hover:scale-105">
                    LD
                </div>
                <div class="flex flex-col">
                    <span class="font-semibold text-sm tracking-tight leading-none">Library Digital</span>
                    <span class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5">Katalog & Peminjaman</span>
                </div>
            </a>

            {{-- Kanan Navbar: Tema, Pinjaman Saya & Profil Dropdown --}}
            <div class="flex items-center gap-2.5">
                <flux:button variant="ghost" size="sm" icon="sun" x-data
                    x-on:click="$flux.appearance = $flux.appearance === 'dark' ? 'light' : 'dark'" title="Ganti Tema" />

                @auth
                    <flux:modal.trigger name="my-borrowings-modal">
                        <flux:button variant="outline" size="sm" icon="book-open">
                            <span class="hidden sm:inline">Pinjaman Saya</span>
                        </flux:button>
                    </flux:modal.trigger>

                    {{-- Dropdown Profil Pengguna --}}
                    <flux:dropdown position="bottom" align="end">
                        <button type="button"
                            class="flex items-center gap-2 rounded-full border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 pl-1.5 pr-2.5 py-1 text-left hover:border-zinc-300 dark:hover:border-zinc-700 transition cursor-pointer">
                            <span
                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 text-[11px] font-bold uppercase">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </span>
                            <span
                                class="hidden md:block text-xs font-medium text-zinc-800 dark:text-zinc-200 max-w-[120px] truncate">
                                {{ auth()->user()->name }}
                            </span>
                            <flux:icon name="chevron-down" class="h-3.5 w-3.5 text-zinc-400" />
                        </button>

                        <flux:menu class="w-56">
                            {{-- Info Akun --}}
                            <div class="px-3 py-2">
                                <p class="text-xs font-semibold text-zinc-900 dark:text-white truncate">
                                    {{ auth()->user()->name }}
                                </p>
                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ auth()->user()->email }}
                                </p>
                            </div>

                            <flux:menu.separator />

                            <flux:modal.trigger name="my-borrowings-modal">
                                <flux:menu.item icon="book-open" class="cursor-pointer">
                                    Pinjaman Saya
                                </flux:menu.item>
                            </flux:modal.trigger>

                            @if (auth()->user()->isAdmin())
                                <flux:menu.item icon="squares-2x2" href="{{ route('dashboard') }}" wire:navigate>
                                    Panel Admin
                                </flux:menu.item>
                            @endif

                            <flux:menu.separator />

                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item type="submit" icon="arrow-right-start-on-rectangle" variant="danger"
                                    class="w-full cursor-pointer">
                                    Keluar
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                @else
                    <flux:button href="{{ route('login') }}" variant="primary" size="sm" wire:navigate>
                        Masuk
                    </flux:button>
                @endauth
            </div>
        </div>
    </header>

    {{-- Konten Utama --}}
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-10">
        {{ $slot }}
    </main>

    {{-- Footer Bersih --}}
    <footer class="border-t border-zinc-200/80 dark:border-zinc-800/80 bg-white dark:bg-zinc-950 py-6 mt-16">
        <div
            class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400">
            <div class="flex items-center gap-2">
                <span class="font-medium text-zinc-700 dark:text-zinc-300">Library Digital</span>
                <span>•</span>
                <span>© {{ date('Y') }} Hak Cipta Dilindungi</span>
            </div>
            <span>Sistem Informasi & Peminjaman Buku Mandiri</span>
        </div>
    </footer>

    @fluxScripts
</body>

</html>