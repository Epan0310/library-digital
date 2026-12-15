<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

new #[Layout('layouts.public')]
    class extends Component {
    use WithPagination;

    public string $search = '';
    public string $selectedCategory = '';
    public ?Book $selectedBook = null;

    // State Form Peminjaman Instan
    public bool $showBorrowForm = false;
    public int $borrowQuantity = 1;
    public int $durationDays = 7;
    public ?Borrowing $justBorrowed = null;

    public function mount(): void
    {
        // Jalankan pengecekan auto-return untuk semua pinjaman yang melewati deadline
        Borrowing::processAutoReturns();
    }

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
        $this->resetValidation();
        $this->selectedBook = Book::with('category')->findOrFail($bookId);
        $this->showBorrowForm = false;
        $this->justBorrowed = null;
        $this->borrowQuantity = 1;
        $this->durationDays = 7;

        Flux::modal('book-detail-modal')->show();
    }

    public function borrowNow(): void
    {
        if (!Auth::check()) {
            $this->redirect(route('login'), navigate: true);
            return;
        }

        if (!$this->selectedBook) {
            return;
        }

        $book = Book::findOrFail($this->selectedBook->id);

        $this->validate([
            'borrowQuantity' => ['required', 'integer', 'min:1', 'max:' . max(1, $book->stock)],
            'durationDays' => ['required', 'integer', 'in:1,3,7'],
        ], [
            'borrowQuantity.max' => "Stok tersedia hanya {$book->stock} eksemplar.",
        ]);

        $user = Auth::user();
        $now = now();

        DB::transaction(function () use ($book, $user, $now) {
            $this->justBorrowed = Borrowing::create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'borrower_name' => $user->name,
                'borrower_phone' => $user->email,
                'quantity' => $this->borrowQuantity,
                'borrowed_at' => $now,
                'due_date' => $now->copy()->addDays($this->durationDays),
                'status' => 'borrowed',
            ]);

            $book->decrement('stock', $this->borrowQuantity);
        });

        $this->selectedBook = $book->fresh('category');
        $this->showBorrowForm = false;
    }

    public function returnMyBook(int $borrowingId): void
    {
        if (!Auth::check()) {
            return;
        }

        $borrowing = Borrowing::with('book')
            ->where('id', $borrowingId)
            ->where('user_id', Auth::id())
            ->where('status', 'borrowed')
            ->firstOrFail();

        DB::transaction(function () use ($borrowing) {
            $borrowing->update([
                'status' => 'returned',
                'returned_at' => now(),
            ]);

            $borrowing->book?->increment('stock', $borrowing->quantity);
        });
    }

    /**
     * Daftar pinjaman aktif milik user yang sedang login
     */
    #[Computed]
    public function myActiveBorrowings()
    {
        if (!Auth::check()) {
            return collect();
        }

        return Borrowing::with('book')
            ->where('user_id', Auth::id())
            ->where('status', 'borrowed')
            ->orderBy('due_date')
            ->get();
    }

    /**
     * Riwayat pinjaman milik user yang sudah kembali (manual maupun otomatis)
     */
    #[Computed]
    public function myHistoryBorrowings()
    {
        if (!Auth::check()) {
            return collect();
        }

        return Borrowing::with('book')
            ->where('user_id', Auth::id())
            ->where('status', 'returned')
            ->latest('returned_at')
            ->take(5)
            ->get();
    }

    /**
     * Peringatan pinjaman yang mendekati deadline (<= 24 jam atau <= 1 jam)
     */
    #[Computed]
    public function deadlineWarnings()
    {
        return $this->myActiveBorrowings->filter(function ($item) {
            $hoursLeft = now()->diffInHours($item->due_date, false);
            return $hoursLeft >= 0 && $hoursLeft <= 24;
        });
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

<div class="space-y-8">
    {{-- Banner Peringatan Deadline (Muncul Otomatis jika H-24 Jam atau H-1 Jam) --}}
    @if ($this->deadlineWarnings->isNotEmpty())
        <div class="rounded-2xl border border-amber-300/80 dark:border-amber-700/60 bg-amber-50 dark:bg-amber-950/40 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-200/70 dark:bg-amber-900/70 text-amber-700 dark:text-amber-300">
                    <flux:icon name="clock" class="h-5 w-5" />
                </div>
                <div class="space-y-1 text-xs sm:text-sm">
                    <p class="font-semibold text-amber-900 dark:text-amber-200">
                        Pengingat Batas Waktu Peminjaman!
                    </p>
                    @foreach ($this->deadlineWarnings as $warn)
                        @php
                            $minutesLeft = max(1, (int) now()->diffInMinutes($warn->due_date, false));
                            $hoursLeft = intdiv($minutesLeft, 60);
                        @endphp
                        <p class="text-amber-800 dark:text-amber-300/90">
                            Buku <span class="font-semibold">"{{ $warn->book?->title }}"</span> akan berakhir dalam
                            <span class="font-bold underline">
                                {{ $hoursLeft >= 1 ? $hoursLeft . ' jam lagi' : $minutesLeft . ' menit lagi (H-1 Jam!)' }}
                            </span>
                            ({{ $warn->due_date->format('d M Y, H:i') }}) dan otomatis dikembalikan jika melewati tenggat.
                        </p>
                    @endforeach
                </div>
            </div>

            <flux:modal.trigger name="my-borrowings-modal">
                <flux:button size="sm" variant="outline" class="shrink-0">
                    Lihat Pinjaman Saya
                </flux:button>
            </flux:modal.trigger>
        </div>
    @endif

    {{-- Kotak Hero Utama --}}
    <section class="relative overflow-hidden rounded-3xl border border-zinc-200 dark:border-zinc-800 bg-gradient-to-br from-white via-zinc-50 to-zinc-100/80 dark:from-zinc-900 dark:via-zinc-950 dark:to-zinc-900/90 p-6 sm:p-10 lg:p-12 shadow-sm">
        <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-emerald-500/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-zinc-500/10 blur-3xl"></div>

        <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            {{-- Kolom Kiri --}}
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
                        Temukan bacaan fiksi, pengembangan diri, hingga literatur pemrograman. Pinjam langsung secara instan tanpa antre dengan durasi otomatis.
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

            {{-- Kolom Kanan: Kartu Buku Sorotan --}}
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
                                    {{ $this->featuredBook->description ?: 'Klik untuk melihat deskripsi lengkap dan meminjam buku.' }}
                                </p>
                                <div class="pt-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                    Lihat & Pinjam →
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

        {{-- Grid Katalog Buku --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-6">
            @forelse ($this->books as $book)
                <article
                    wire:key="catalog-book-{{ $book->id }}"
                    wire:click="showDetail({{ $book->id }})"
                    class="group cursor-pointer flex flex-col rounded-2xl border border-zinc-200/80 dark:border-zinc-800/80 bg-white dark:bg-zinc-900/60 p-3.5 transition duration-200 hover:border-zinc-400 dark:hover:border-zinc-600 hover:shadow-md"
                >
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
                                {{ $book->stock > 0 ? 'Pinjam →' : 'Detail →' }}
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

        <div class="pt-2">
            {{ $this->books->links() }}
        </div>
    </section>

    {{-- Modal Detail Buku & Peminjaman Instan --}}
    <flux:modal name="book-detail-modal" class="md:w-[660px]">
        @if ($selectedBook)
            <div class="space-y-6">
                @if ($justBorrowed)
                    {{-- Konfirmasi Peminjaman Aktif Instan --}}
                    <div class="space-y-5 py-2">
                        <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-950/80">
                                <flux:icon name="check-circle" class="h-6 w-6" />
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-zinc-900 dark:text-white">Buku Berhasil Dipinjam!</h3>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Peminjaman langsung aktif dan otomatis dikembalikan saat melewati batas waktu.</p>
                            </div>
                        </div>

                        <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900/70 p-4 space-y-2.5 text-xs">
                            <div class="flex justify-between">
                                <span class="text-zinc-500">Kode Transaksi</span>
                                <span class="font-mono font-bold text-zinc-900 dark:text-white">{{ $justBorrowed->booking_code }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-zinc-500">Judul Buku</span>
                                <span class="font-semibold text-zinc-900 dark:text-white">{{ $selectedBook->title }} ({{ $justBorrowed->quantity }} eks)</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-zinc-500">Waktu Pinjam</span>
                                <span class="font-medium text-zinc-900 dark:text-white">{{ $justBorrowed->borrowed_at->format('d M Y, H:i') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-zinc-500">Batas Pengembalian Otomatis</span>
                                <span class="font-semibold text-amber-600 dark:text-amber-400">{{ $justBorrowed->due_date->format('d M Y, H:i') }}</span>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <flux:modal.close>
                                <flux:button variant="primary">Selesai</flux:button>
                            </flux:modal.close>
                        </div>
                    </div>
                @else
                    {{-- Detail & Deskripsi Buku --}}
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
                                        Stok Sedang Habis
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
                                <span class="block text-xs font-medium text-zinc-400 mb-1">Deskripsi Buku</span>
                                <p class="text-sm text-zinc-600 dark:text-zinc-300 leading-relaxed">
                                    {{ $selectedBook->description ?: 'Deskripsi belum tersedia untuk buku ini.' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Konfigurasi Peminjaman Instan (Hanya jika sudah login) --}}
                    @if ($showBorrowForm && auth()->check() && $selectedBook->stock > 0)
                        <form wire:submit.prevent="borrowNow" class="space-y-4 pt-4 border-t border-zinc-200 dark:border-zinc-800">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-semibold text-zinc-900 dark:text-white">Konfirmasi Peminjaman ({{ auth()->user()->name }})</h4>
                                <span class="text-xs text-zinc-400">Otomatis kembali saat deadline</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <flux:input label="Jumlah Eksemplar" type="number" min="1" max="{{ $selectedBook->stock }}" wire:model="borrowQuantity" />

                                <flux:select label="Durasi Peminjaman" wire:model="durationDays">
                                    <flux:select.option value="1">1 Hari (24 Jam)</flux:select.option>
                                    <flux:select.option value="3">3 Hari</flux:select.option>
                                    <flux:select.option value="7">7 Hari</flux:select.option>
                                </flux:select>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2">
                                <flux:button type="button" variant="ghost" size="sm" wire:click="$set('showBorrowForm', false)">
                                    Batal
                                </flux:button>
                                <flux:button type="submit" variant="primary" size="sm" icon="check">
                                    Konfirmasi Pinjam Sekarang
                                </flux:button>
                            </div>
                        </form>
                    @else
                        <div class="flex items-center justify-between pt-4 border-t border-zinc-200 dark:border-zinc-800">
                            <flux:modal.close>
                                <flux:button variant="ghost" size="sm">Tutup</flux:button>
                            </flux:modal.close>

                            @if ($selectedBook->stock <= 0)
                                <flux:button variant="outline" size="sm" disabled>
                                    Stok Tidak Tersedia
                                </flux:button>
                            @elseif (auth()->check())
                                <flux:button variant="primary" size="sm" icon="book-open" wire:click="$set('showBorrowForm', true)">
                                    Pinjam Buku Ini
                                </flux:button>
                            @else
                                <flux:button href="{{ route('login') }}" variant="primary" size="sm" icon="arrow-right-end-on-rectangle" wire:navigate>
                                    Login untuk Meminjam
                                </flux:button>
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        @endif
    </flux:modal>

    {{-- Modal Pinjaman Saya (Khusus User yang Login) --}}
    @auth
        <flux:modal name="my-borrowings-modal" class="md:w-[580px]">
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Pinjaman Saya</flux:heading>
                    <flux:subheading>Buku akan otomatis dikembalikan dan stok bertambah kembali saat melewati batas waktu.</flux:subheading>
                </div>

                {{-- Daftar Sedang Dipinjam --}}
                <div class="space-y-2.5">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Sedang Dipinjam ({{ $this->myActiveBorrowings->count() }})</h4>

                    @forelse ($this->myActiveBorrowings as $active)
                        @php
                            $hoursRemaining = now()->diffInHours($active->due_date, false);
                            $isUrgent = $hoursRemaining >= 0 && $hoursRemaining <= 24;
                        @endphp
                        <div class="rounded-xl border {{ $isUrgent ? 'border-amber-400/80 dark:border-amber-600/60 bg-amber-50/40 dark:bg-amber-950/20' : 'border-zinc-200 dark:border-zinc-800' }} p-3.5 flex items-center justify-between gap-4">
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[11px] text-zinc-400">{{ $active->booking_code }}</span>
                                    @if ($isUrgent)
                                        <flux:badge size="sm" color="amber" variant="pill">
                                            {{ $hoursRemaining >= 1 ? "Sisa {$hoursRemaining} jam" : 'Kurang dari 1 jam!' }}
                                        </flux:badge>
                                    @endif
                                </div>
                                <p class="font-semibold text-sm text-zinc-900 dark:text-white truncate">
                                    {{ $active->book?->title ?? '-' }} ({{ $active->quantity }} eks)
                                </p>
                                <p class="text-xs text-zinc-500">
                                    Otomatis kembali: <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $active->due_date->format('d M Y, H:i') }}</span>
                                </p>
                            </div>

                            <flux:button size="sm" variant="outline" wire:click="returnMyBook({{ $active->id }})">
                                Kembalikan
                            </flux:button>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-zinc-200 dark:border-zinc-800 py-6 text-center text-xs text-zinc-400">
                            Anda tidak memiliki pinjaman buku aktif saat ini.
                        </div>
                    @endforelse
                </div>

                {{-- Riwayat Pengembalian --}}
                @if ($this->myHistoryBorrowings->isNotEmpty())
                    <div class="space-y-2 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Riwayat Dikembalikan</h4>
                        <div class="space-y-1.5">
                            @foreach ($this->myHistoryBorrowings as $hist)
                                <div class="flex items-center justify-between text-xs py-1.5 text-zinc-500">
                                    <span class="truncate">{{ $hist->book?->title ?? '-' }} ({{ $hist->quantity }} eks)</span>
                                    <span class="shrink-0 text-emerald-600 dark:text-emerald-400">
                                        Kembali {{ $hist->returned_at?->format('d M, H:i') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex justify-end pt-2 border-t border-zinc-200 dark:border-zinc-800">
                    <flux:modal.close>
                        <flux:button variant="primary" size="sm">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endauth
</div>