<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\Borrowing;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    // Properti untuk modal konfirmasi pengembalian
    public ?int $returningId = null;
    public string $returningBookTitle = '';
    public string $returningBorrowerName = '';
    public int $returningQuantity = 0;

    public function mount(): void
    {
        // Sinkronkan auto-return setiap kali admin membuka halaman ini
        Borrowing::processAutoReturns();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    #[On('borrowing-created')]
    public function handleCreated($message = null)
    {
        if ($message) {
            session()->flash('success', $message);
        }
    }

    #[Computed]
    public function activeCount()
    {
        return Borrowing::where('status', 'borrowed')->count();
    }

    #[Computed]
    public function borrowings()
    {
        return Borrowing::query()
            ->with(['book', 'user'])
            ->when($this->statusFilter, fn($q) => $q->where('status', $this->statusFilter))
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('booking_code', 'like', "%{$this->search}%")
                        ->orWhere('borrower_name', 'like', "%{$this->search}%")
                        ->orWhereHas('book', fn($b) => $b->where('title', 'like', "%{$this->search}%"));
                });
            })
            ->latest()
            ->paginate(8);
    }

    public function confirmReturn(int $id): void
    {
        $borrowing = Borrowing::with('book')->findOrFail($id);

        if ($borrowing->status !== 'borrowed') {
            return;
        }

        $this->returningId = $borrowing->id;
        $this->returningBookTitle = $borrowing->book?->title ?? 'Buku';
        $this->returningBorrowerName = $borrowing->borrower_name;
        $this->returningQuantity = $borrowing->quantity;

        Flux::modal('confirm-return-book')->show();
    }

    public function returnBook(): void
    {
        if (!$this->returningId) {
            return;
        }

        $borrowing = Borrowing::with('book')->findOrFail($this->returningId);

        if ($borrowing->status !== 'borrowed') {
            Flux::modal('confirm-return-book')->close();
            return;
        }

        DB::transaction(function () use ($borrowing) {
            $borrowing->update([
                'status' => 'returned',
                'returned_at' => now(),
            ]);

            $borrowing->book?->increment('stock', $borrowing->quantity);
        });

        $bookTitle = $borrowing->book?->title;
        $this->reset(['returningId', 'returningBookTitle', 'returningBorrowerName', 'returningQuantity']);

        Flux::modal('confirm-return-book')->close();
        session()->flash('success', "Buku \"{$bookTitle}\" berhasil dikembalikan & stok diperbarui!");
    }
};
?>

<div class="max-w-7xl mx-auto space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <flux:heading size="xl" class="text-zinc-800 dark:text-white">Borrowings</flux:heading>
            <flux:subheading size="lg" class="text-zinc-600 dark:text-zinc-400">
                Pantau peminjaman mandiri member, tenggat auto-return & catat peminjaman manual
            </flux:subheading>
        </div>

        <flux:badge color="amber" variant="pill" icon="book-open">
            {{ $this->activeCount }} Transaksi Sedang Dipinjam
        </flux:badge>
    </div>

    <flux:separator variant="subtle" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <flux:modal.trigger name="create-borrowing">
            <flux:button variant="primary" icon="plus" color="primary">Catat Pinjam Manual</flux:button>
        </flux:modal.trigger>

        <div class="flex flex-col sm:flex-row items-center gap-3">
            <flux:select wire:model.live="statusFilter" class="w-full sm:w-44">
                <flux:select.option value="">Semua Status</flux:select.option>
                <flux:select.option value="borrowed">Sedang Dipinjam</flux:select.option>
                <flux:select.option value="returned">Dikembalikan</flux:select.option>
            </flux:select>

            <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari kode, peminjam, atau judul..."
                icon="magnifying-glass" class="w-full sm:w-72" />
        </div>
    </div>

    <livewire:borrowing.create />

    <div wire:key="flash-{{ now()->timestamp }}">
        <x-flash-message />
    </div>

    <div class="overflow-x-auto">
        <flux:table :paginate="$this->borrowings">
            <flux:table.columns>
                <flux:table.column>Kode</flux:table.column>
                <flux:table.column>Peminjam</flux:table.column>
                <flux:table.column>Buku</flux:table.column>
                <flux:table.column>Jumlah</flux:table.column>
                <flux:table.column>Batas Auto-Return</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->borrowings as $item)
                    <flux:table.row :key="$item->id">
                        <flux:table.cell class="font-mono text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                            {{ $item->booking_code ?? '-' }}
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-1.5">
                                <span class="font-medium text-zinc-900 dark:text-white">{{ $item->borrower_name }}</span>
                                @if ($item->user_id)
                                    <flux:badge size="sm" variant="pill">Member</flux:badge>
                                @endif
                            </div>
                            @if ($item->borrower_phone)
                                <div class="text-xs text-zinc-400">{{ $item->borrower_phone }}</div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="font-medium">{{ $item->book?->title ?? '-' }}</flux:table.cell>
                        <flux:table.cell>{{ $item->quantity }} eks</flux:table.cell>
                        <flux:table.cell>
                            <div class="text-sm text-zinc-800 dark:text-zinc-200">
                                {{ $item->due_date->format('d M Y, H:i') }}
                            </div>
                            @if ($item->status === 'borrowed')
                                @php
                                    $hoursLeft = now()->diffInHours($item->due_date, false);
                                @endphp
                                <div class="text-xs {{ $hoursLeft <= 24 ? 'text-amber-500 font-medium' : 'text-zinc-400' }}">
                                    {{ $item->due_date->diffForHumans() }}
                                </div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($item->status === 'borrowed')
                                <flux:badge size="sm" color="amber" variant="pill">Dipinjam</flux:badge>
                            @else
                                <flux:badge size="sm" color="emerald" variant="pill">
                                    Kembali ({{ $item->returned_at?->format('d/m H:i') }})
                                </flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($item->status === 'borrowed')
                                <flux:button size="sm" variant="outline" icon="arrow-uturn-left"
                                    wire:click="confirmReturn({{ $item->id }})">
                                    Kembalikan
                                </flux:button>
                            @else
                                <span class="text-xs text-zinc-400">Selesai</span>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="text-center py-6 text-zinc-500">
                            Belum ada data transaksi peminjaman.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    {{-- Modal Konfirmasi Pengembalian Manual --}}
    <flux:modal name="confirm-return-book" class="min-w-[24rem] max-w-md">
        <div class="space-y-6">
            <div class="flex items-start gap-4">
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <flux:icon name="arrow-uturn-left" class="h-5 w-5" />
                </div>
                <div class="space-y-1.5">
                    <flux:heading size="lg">Selesaikan Peminjaman Lebih Awal</flux:heading>
                    <flux:subheading>
                        Status peminjaman akan ditandai selesai dan stok buku langsung ditambahkan kembali.
                    </flux:subheading>
                </div>
            </div>

            <div
                class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900/60 p-3.5 space-y-1.5 text-sm">
                <div class="flex justify-between gap-2">
                    <span class="text-zinc-500 dark:text-zinc-400">Judul Buku</span>
                    <span class="font-medium text-zinc-900 dark:text-white text-right">{{ $returningBookTitle }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-zinc-500 dark:text-zinc-400">Peminjam</span>
                    <span class="font-medium text-zinc-900 dark:text-white">{{ $returningBorrowerName }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-zinc-500 dark:text-zinc-400">Stok Bertambah</span>
                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">+{{ $returningQuantity }}
                        eksemplar</span>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" icon="check" wire:click="returnBook">
                    Ya, Kembalikan Sekarang
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>