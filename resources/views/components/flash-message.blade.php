@foreach (['success', 'error', 'warning', 'info'] as $type)
    @php
        $styles = match ($type) {
            'success' => [
                'border' => 'border-zinc-200 dark:border-zinc-700 border-l-4 border-l-emerald-500',
                'iconBg' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400',
                'title' => 'text-zinc-900 dark:text-white',
            ],
            'error' => [
                'border' => 'border-zinc-200 dark:border-zinc-700 border-l-4 border-l-rose-500',
                'iconBg' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400',
                'title' => 'text-zinc-900 dark:text-white',
            ],
            'warning' => [
                'border' => 'border-zinc-200 dark:border-zinc-700 border-l-4 border-l-amber-500',
                'iconBg' => 'bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400',
                'title' => 'text-zinc-900 dark:text-white',
            ],
            'info' => [
                'border' => 'border-zinc-200 dark:border-zinc-700 border-l-4 border-l-sky-500',
                'iconBg' => 'bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400',
                'title' => 'text-zinc-900 dark:text-white',
            ],
        };
    @endphp

    @if (session()->has($type))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3500)"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-4"
            x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed top-5 right-5 z-50 w-full max-w-sm bg-white dark:bg-zinc-900 border {{ $styles['border'] }} rounded-xl shadow-lg shadow-zinc-200/60 dark:shadow-black/40 p-4 flex items-start gap-3.5"
            role="alert">

            {{-- Ikon Status --}}
            <div class="shrink-0 w-8 h-8 rounded-lg {{ $styles['iconBg'] }} flex items-center justify-center mt-0.5">
                @if ($type === 'success')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                @elseif ($type === 'error')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                @elseif ($type === 'warning')
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                @else
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                    </svg>
                @endif
            </div>

            {{-- Teks Pesan --}}
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold {{ $styles['title'] }}">
                    {{ ucfirst($type) }}
                </p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 leading-relaxed">
                    {{ session($type) }}
                </p>
            </div>

            {{-- Tombol Tutup Manual --}}
            <button @click="show = false" type="button"
                class="shrink-0 text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200 transition-colors p-1 rounded-lg hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif
@endforeach