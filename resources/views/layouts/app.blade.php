<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Library Digital' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>

<body class="min-h-screen bg-white dark:bg-zinc-900">
    <flux:sidebar sticky stashable class="bg-zinc-50 dark:bg-zinc-950 border-r border-zinc-200 dark:border-zinc-800">
        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

        {{-- 1. Logo Brand di Paling Atas --}}
        <div class="flex items-center gap-2.5 px-2 py-1.5">
            <div
                class="flex h-8 w-8 items-center justify-center rounded-lg bg-zinc-900 text-white dark:bg-white dark:text-zinc-900 font-bold text-sm">
                LD
            </div>
            <span class="font-semibold text-base text-zinc-900 dark:text-white tracking-tight">Library Digital</span>
        </div>

        {{-- 2. Navigasi Menu Utama --}}
        <flux:navlist variant="outline" class="mt-4">
            <flux:navlist.group heading="Menu Utama" class="grid">
                <flux:navlist.item icon="home" href="{{ route('dashboard') }}"
                    :current="request()->routeIs('dashboard')" wire:navigate>
                    Dashboard
                </flux:navlist.item>

                <flux:navlist.item icon="tag" href="{{ route('categories.index') }}"
                    :current="request()->routeIs('categories.*')" wire:navigate>
                    Categories
                </flux:navlist.item>

                <flux:navlist.item icon="book-open" href="{{ route('books.index') }}"
                    :current="request()->routeIs('books.*')" wire:navigate>
                    Books
                </flux:navlist.item>

                <flux:navlist.item icon="clipboard-document-check" href="{{ route('borrowings.index') }}"
                    :current="request()->routeIs('borrowings.*')" wire:navigate>
                    Borrowings
                </flux:navlist.item>
            </flux:navlist.group>
        </flux:navlist>

        <flux:spacer />

        {{-- 3. Bagian Bawah Sidebar: Katalog Publik, Theme Switcher & Profil Akun --}}
        <div class="space-y-3">
            <flux:navlist variant="outline">
                <flux:navlist.item icon="globe-alt" href="{{ route('home') }}" wire:navigate>
                    Lihat Katalog Publik
                </flux:navlist.item>

                <flux:navlist.item icon="sun" x-data
                    x-on:click="$flux.appearance = $flux.appearance === 'dark' ? 'light' : 'dark'"
                    class="cursor-pointer">
                    Toggle Theme
                </flux:navlist.item>
            </flux:navlist>

            @auth
                <div
                    class="pt-3 border-t border-zinc-200 dark:border-zinc-800 px-2 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-zinc-200 dark:bg-zinc-800 text-xs font-semibold text-zinc-700 dark:text-zinc-200 uppercase">
                            {{ substr(auth()->user()->name, 0, 1) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-zinc-900 dark:text-white truncate">
                                {{ auth()->user()->name }}
                            </p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">
                                {{ auth()->user()->email }}
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <flux:button type="submit" variant="ghost" size="sm" icon="arrow-right-start-on-rectangle"
                            title="Logout" />
                    </form>
                </div>
            @endauth
        </div>
    </flux:sidebar>

    {{-- Header Mobile --}}
    <flux:header class="lg:hidden border-b border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
        <flux:spacer />
        <span class="font-semibold text-sm text-zinc-900 dark:text-white">Library Digital</span>
    </flux:header>

    {{-- Area Konten Utama --}}
    <flux:main class="p-6 lg:p-8">
        {{ $slot }}
    </flux:main>

    @fluxScripts
</body>

</html>