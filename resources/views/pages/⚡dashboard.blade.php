<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Models\Category;
use App\Models\Book;
use App\Models\Borrowing;

new class extends Component {
    public function mount(): void
    {
        Borrowing::processAutoReturns();
    }

    #[Computed]
    public function totalCategories()
    {
        return Category::count();
    }

    #[Computed]
    public function totalBooks()
    {
        return Book::count();
    }

    #[Computed]
    public function totalStock()
    {
        return Book::sum('stock');
    }

    #[Computed]
    public function totalCopies()
    {
        return Book::sum('total_copies');
    }

    #[Computed]
    public function recentBooks()
    {
        return Book::with('category')->latest()->take(5)->get();
    }
};
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div>
        <flux:heading size="xl" class="text-zinc-800 dark:text-white">Dashboard</flux:heading>
        <flux:subheading size="lg" class="text-zinc-600 dark:text-zinc-400">
            Selamat datang kembali, {{ auth()->user()->name }}! Berikut ringkasan perpustakaan hari ini.
        </flux:subheading>
    </div>

    <flux:separator variant="subtle" />

    {{-- Kartu Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 space-y-2">
            <div class="flex items-center justify-between text-zinc-500 dark:text-zinc-400">
                <span class="text-sm font-medium">Total Kategori</span>
                <flux:icon name="tag" class="w-5 h-5" />
            </div>
            <div class="text-3xl font-bold text-zinc-900 dark:text-white">{{ $this->totalCategories }}</div>
            <div class="text-xs text-zinc-500">Kategori aktif terdaftar</div>
        </div>

        <div class="p-5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 space-y-2">
            <div class="flex items-center justify-between text-zinc-500 dark:text-zinc-400">
                <span class="text-sm font-medium">Judul Buku</span>
                <flux:icon name="book-open" class="w-5 h-5" />
            </div>
            <div class="text-3xl font-bold text-zinc-900 dark:text-white">{{ $this->totalBooks }}</div>
            <div class="text-xs text-zinc-500">Judul buku berbeda</div>
        </div>

        <div class="p-5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 space-y-2">
            <div class="flex items-center justify-between text-zinc-500 dark:text-zinc-400">
                <span class="text-sm font-medium">Stok Tersedia</span>
                <flux:icon name="check-circle" class="w-5 h-5 text-emerald-500" />
            </div>
            <div class="text-3xl font-bold text-zinc-900 dark:text-white">{{ $this->totalStock }}</div>
            <div class="text-xs text-zinc-500">Eksemplar siap dipinjam</div>
        </div>

        <div class="p-5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 space-y-2">
            <div class="flex items-center justify-between text-zinc-500 dark:text-zinc-400">
                <span class="text-sm font-medium">Total Koleksi</span>
                <flux:icon name="archive-box" class="w-5 h-5" />
            </div>
            <div class="text-3xl font-bold text-zinc-900 dark:text-white">{{ $this->totalCopies }}</div>
            <div class="text-xs text-zinc-500">Seluruh eksemplar fisik</div>
        </div>
    </div>

    {{-- Daftar Buku Terbaru --}}
    <div class="space-y-3 pt-2">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">Buku Terbaru Ditambahkan</flux:heading>
            <flux:button href="{{ route('books.index') }}" variant="ghost" size="sm" icon-trailing="arrow-right"
                wire:navigate>
                Lihat Semua
            </flux:button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-800">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Cover</flux:table.column>
                    <flux:table.column>Title</flux:table.column>
                    <flux:table.column>Author</flux:table.column>
                    <flux:table.column>Category</flux:table.column>
                    <flux:table.column>Stock</flux:table.column>
                    <flux:table.column>Added</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->recentBooks as $book)
                        <flux:table.row :key="$book->id">
                            <flux:table.cell>
                                @if ($book->cover_path)
                                    <img src="{{ asset('storage/' . $book->cover_path) }}" alt="{{ $book->title }}"
                                        class="w-9 h-12 object-cover rounded">
                                @else
                                    <div
                                        class="w-9 h-12 bg-zinc-100 dark:bg-zinc-800 rounded flex items-center justify-center text-[9px] text-zinc-400">
                                        No Cover</div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="font-medium text-zinc-900 dark:text-white">{{ $book->title }}
                            </flux:table.cell>
                            <flux:table.cell>{{ $book->author }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" variant="pill">{{ $book->category?->name ?? '-' }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>{{ $book->stock }} / {{ $book->total_copies }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-500">{{ $book->created_at->diffForHumans() }}
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="text-center py-6 text-zinc-500">
                                Belum ada data buku. Silakan tambahkan buku pertama kamu!
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </div>
</div>