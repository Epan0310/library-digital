<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Book;
use App\Models\Category;

new #[Layout('layouts.public')]
    class extends Component {
    use WithPagination;

    public string $search = '';
    public string $selectedCategory = '';
    public ?Book $selectedBook = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedCategory(): void
    {
        $this->resetPage();
    }

    public function filterCategory(string $categoryId): void
    {
        $this->selectedCategory = $this->selectedCategory === $categoryId ? '' : $categoryId;
        $this->resetPage();
    }

    public function quickSearch(string $keyword): void
    {
        $this->search = $keyword;
        $this->selectedCategory = '';
        $this->resetPage();
    }

    public function showDetail(int $bookId): void
    {
        $this->selectedBook = Book::with('category')->findOrFail($bookId);
        Flux::modal('book-detail-modal')->show();
    }

    #[Computed]
    public function featuredBook()
    {
        return Book::with('category')->where('stock', '>', 0)->latest()->first();
    }

    #[Computed]
    public function categories()
    {
        return Category::withCount('books')
            ->having('books_count', '>', 0)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function books()
    {
        return Book::query()
            ->with('category')
            ->when($this->selectedCategory, fn($q) => $q->where('category_id', $this->selectedCategory))
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('title', 'like', "%{$this->search}%")
                        ->orWhere('author', 'like', "%{$this->search}%")
                        ->orWhere('isbn', 'like', "%{$this->search}%");
                });
            })
            ->latest()
            ->paginate(8);
    }

    #[Computed]
    public function stats()
    {
        return [
            'titles' => Book::count(),
            'copies' => Book::sum('stock'),
            'categories' => Category::has('books')->count(),
        ];
    }
};
?>

<div class="space-y-10">
    {{-- Kotak Hero Utama (Upgraded Split Layout) --}}
    <section class="relative overflow-hidden rounded-3xl border border-zinc-200 dark:border-zinc-800 bg-gradient-to-br from-white via-zinc-50 to-zinc-100/80 dark:from-zinc-900 dark:via-zinc-950 dark:to-zinc-900/90 p-6 sm:p-10 lg:p-12 shadow-sm">
        {{-- Aksen Cahaya Halus di Background --}}
        <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-emerald-500/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-zinc-500/10 blur-3xl"></div>

        <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            {{-- Kolom Kiri: Headline, Search & Statistik --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 rounded-full border border-zinc-200 dark:border-zinc-800 bg-white/80 dark:bg-zinc-900/80 px-3 py-1 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Katalog Perpustakaan Digital
                </div>

                <div class="space-y-3">
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight text-zinc-900 dark:text-white leading-[1.15]">
                        Jelajahi Koleksi Buku & Referensi Terbaik Kami
                    </h1>
                    <p class="text-sm sm:text-base text-zinc-600 dark:text-zinc-400 max-w-xl leading-relaxed">
                        Temukan bacaan fiksi, pengembangan diri, hingga literatur pemrograman. Cek ketersediaan stok secara real-time sebelum meminjam di perpustakaan.
                    </p>
                </div>

                {{-- Search Bar & Quick Tags --}}
                <div class="space-y-2.5 max-w-xl">
                    <div class="relative flex items-center">
                        <flux:input
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari judul buku, nama penulis, atau ISBN..."
                            icon="magnifying-glass"
                            size="lg"
                            class="w-full"
                        />
                        @if ($search !== '')
                            <button
                                type="button"
                                wire:click="$set('search', '')"
                                class="absolute right-3 text-xs text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 cursor-pointer"
                            >
                                Reset
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                        <span>Populer:</span>
                        @foreach (['Atomic Habits', 'Clean Code', 'Laut Bercerita', 'Filosofi Teras'] as $tag)
                            <button
                                type="button"
                                wire:click="quickSearch('{{ $tag }}')"
                                class="px-2.5 py-0.5 rounded-md bg-zinc-200/70 dark:bg-zinc-800/80 hover:bg-zinc-300/80 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 transition cursor-pointer"
                            >
                                {{ $tag }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Statistik Ringkas --}}
                <div class="pt-4 border-t border-zinc-200/80 dark:border-zinc-800/80 grid grid-cols-3 gap-4 max-w-md">
                    <div>
                        <div class="text-xl sm:text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['titles'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">Judul Buku</div>
                    </div>
                    <div>
                        <div class="text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $this->stats['copies'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">Stok Tersedia</div>
                    </div>
                    <div>
                        <div class="text-xl sm:text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['categories'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">Kategori Aktif</div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Kartu Buku Sorotan (Featured Book Spotlight) --}}
            @if ($this->featuredBook)
                <div class="lg:col-span-5">
                    <div
                        wire:click="showDetail({{ $this->featuredBook->id }})"
                        class="group cursor-pointer rounded-2xl border border-zinc-200/90 dark:border-zinc-800 bg-white/90 dark:bg-zinc-900/90 p-5 shadow-sm hover:border-zinc-400 dark:hover:border-zinc-600 transition"
                    >
                        <div class="flex items-center justify-between text-[11px] font-medium text-zinc-500 dark:text-zinc-400 mb-3">
                            <span class="uppercase tracking-wider">Koleksi Terbaru</span>
                            <span class="text-emerald-600 dark:text-emerald-400">Tersedia {{ $this->featuredBook->stock }} eks</span>
                        </div>

                        <div class="flex gap-4 items-center">
                            <div class="w-24 sm:w-28 shrink-0 aspect-[2/3] rounded-lg overflow-hidden bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 shadow-xs">
                                @if ($this->featuredBook->cover_path)
                                    <img
                                        src="{{ asset('storage/' . $this->featuredBook->cover_path) }}"
                                        alt="{{ $this->featuredBook->title }}"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                    >
                                @else
                                    <div class="h-full w-full flex items-center justify-center text-[10px] text-zinc-400">No Cover</div>
                                @endif
                            </div>

                            <div class="space-y-2 min-w-0 flex-1">
                                <span class="inline-block text-[11px] px-2 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300">
                                    {{ $this->featuredBook->category?->name ?? 'Umum' }}
                                </span>
                                <h2 class="font-bold text-base sm:text-lg text-zinc-900 dark:text-white line-clamp-1 group-hover:underline">
                                    {{ $this->featuredBook->title }}
                                </h2>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $this->featuredBook->author }}
                                </p>
                                <p class="text-xs text-zinc-600 dark:text-zinc-400 line-clamp-2 leading-relaxed">
                                    {{ $this->featuredBook->description ?: 'Klik untuk melihat sinopsis dan informasi ketersediaan buku.' }}
                                </p>
                                <div class="pt-1 text-xs font-medium text-zinc-900 dark:text-zinc-200">
                                    Baca sinopsis →
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Filter Kategori & Daftar Buku --}}
    <section class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button
                    type="button"
                    wire:click="filterCategory('')"
                    class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition cursor-pointer {{ $selectedCategory === '' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900 shadow-xs' : 'bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 text-zinc-600 dark:text-zinc-400 hover:border-zinc-400 dark:hover:border-zinc-600' }}"
                >
                    Semua Koleksi
                </button>

                @foreach ($this->categories as $category)
                    <button
                        type="button"
                        wire:click="filterCategory('{{ $category->id }}')"
                        class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition cursor-pointer {{ $selectedCategory === (string) $category->id ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900 shadow-xs' : 'bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 text-zinc-600 dark:text-zinc-400 hover:border-zinc-400 dark:hover:border-zinc-600' }}"
                    >
                        {{ $category->name }}
                        <span class="ml-1 opacity-60">({{ $category->books_count }})</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Grid Katalog Buku --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-6">
            @forelse ($this->books as $book)
                <article
                    wire:key="catalog-book-{{ $book->id }}"
                    wire:click="showDetail({{ $book->id }})"
                    class="group cursor-pointer flex flex-col rounded-2xl border border-zinc-200/80 dark:border-zinc-800/80 bg-white dark:bg-zinc-900/60 p-3.5 transition duration-200 hover:border-zinc-400 dark:hover:border-zinc-600 hover:shadow-md"
                >
                    {{-- Cover Buku Bersih Tanpa Tertutup Badge --}}
                    <div class="aspect-[2/3] w-full rounded-xl bg-zinc-100 dark:bg-zinc-950 overflow-hidden border border-zinc-200/60 dark:border-zinc-800">
                        @if ($book->cover_path)
                            <img
                                src="{{ asset('storage/' . $book->cover_path) }}"
                                alt="{{ $book->title }}"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                            >
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center text-zinc-400 p-4 text-center">
                                <flux:icon name="book-open" class="h-8 w-8 mb-2 opacity-40" />
                                <span class="text-[11px]">Tanpa Sampul</span>
                            </div>
                        @endif
                    </div>

                    {{-- Info Buku --}}
                    <div class="pt-3.5 px-1 space-y-1.5 flex-1 flex flex-col justify-between">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="text-zinc-500 dark:text-zinc-400 truncate">{{ $book->category?->name ?? 'Umum' }}</span>
                                @if ($book->stock > 0)
                                    <span class="inline-flex items-center gap-1 shrink-0 font-medium text-emerald-600 dark:text-emerald-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        {{ $book->stock }} ada
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 shrink-0 text-red-500">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                        Habis
                                    </span>
                                @endif
                            </div>

                            <h3 class="font-semibold text-sm sm:text-base text-zinc-900 dark:text-white line-clamp-1 group-hover:underline">
                                {{ $book->title }}
                            </h3>

                            <p class="text-xs text-zinc-500 dark:text-zinc-400 line-clamp-1">
                                {{ $book->author }}
                            </p>
                        </div>

                        <div class="pt-2.5 mt-2 border-t border-zinc-100 dark:border-zinc-800/80 flex items-center justify-between text-[11px] text-zinc-400">
                            <span>{{ $book->publish_year ?? '-' }}</span>
                            <span class="font-medium text-zinc-700 dark:text-zinc-300 group-hover:translate-x-0.5 transition">
                                Detail →
                            </span>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full py-16 text-center space-y-2 rounded-2xl border border-dashed border-zinc-300 dark:border-zinc-800">
                    <p class="text-sm font-medium text-zinc-900 dark:text-white">Buku tidak ditemukan</p>
                    <p class="text-xs text-zinc-500">Coba gunakan kata kunci pencarian atau kategori lain.</p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        <div class="pt-2">
            {{ $this->books->links() }}
        </div>
    </section>

    {{-- Modal Detail Buku --}}
    <flux:modal name="book-detail-modal" class="md:w-[620px]">
        @if ($selectedBook)
            <div class="space-y-6">
                <div class="flex flex-col sm:flex-row gap-6">
                    <div class="w-36 sm:w-44 mx-auto sm:mx-0 shrink-0">
                        @if ($selectedBook->cover_path)
                            <img
                                src="{{ asset('storage/' . $selectedBook->cover_path) }}"
                                alt="{{ $selectedBook->title }}"
                                class="w-full aspect-[2/3] object-cover rounded-lg border border-zinc-200 dark:border-zinc-800 shadow-sm"
                            >
                        @else
                            <div class="w-full aspect-[2/3] bg-zinc-100 dark:bg-zinc-900 rounded-lg flex items-center justify-center text-xs text-zinc-400">
                                Tanpa Sampul
                            </div>
                        @endif
                    </div>

                    <div class="space-y-3 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                                {{ $selectedBook->category?->name ?? 'Umum' }}
                            </span>
                            @if ($selectedBook->stock > 0)
                                <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400">
                                    Tersedia {{ $selectedBook->stock }} dari {{ $selectedBook->total_copies }}
                                </span>
                            @else
                                <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-red-50 dark:bg-red-950/60 text-red-600 dark:text-red-400">
                                    Sedang Dipinjam Semua
                                </span>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $selectedBook->title }}</h3>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $selectedBook->author }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 text-xs border-y border-zinc-200 dark:border-zinc-800">
                            <div>
                                <span class="block text-zinc-400">ISBN</span>
                                <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $selectedBook->isbn }}</span>
                            </div>
                            <div>
                                <span class="block text-zinc-400">Penerbit</span>
                                <span class="font-medium text-zinc-800 dark:text-zinc-200">
                                    {{ $selectedBook->publisher ?? '-' }}{{ $selectedBook->publish_year ? ', ' . $selectedBook->publish_year : '' }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <span class="block text-xs font-medium text-zinc-400 mb-1">Tentang Buku</span>
                            <p class="text-sm text-zinc-600 dark:text-zinc-300 leading-relaxed">
                                {{ $selectedBook->description ?: 'Sinopsis belum tersedia untuk buku ini.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-zinc-200 dark:border-zinc-800">
                    <span class="text-xs text-zinc-500">Sebutkan ISBN di atas kepada petugas untuk meminjam.</span>
                    <flux:modal.close>
                        <flux:button variant="primary" size="sm">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>
</div>