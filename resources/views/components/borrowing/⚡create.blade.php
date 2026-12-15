<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Models\Book;
use App\Livewire\Forms\BorrowingForm;

new class extends Component {
    public BorrowingForm $form;

    public function mount(): void
    {
        $this->form->borrowed_at = now()->toDateString();
        $this->form->due_date = now()->addDays(7)->toDateString();
    }

    #[Computed]
    public function availableBooks()
    {
        return Book::where('stock', '>', 0)->orderBy('title')->get();
    }

    public function save(): void
    {
        $this->form->store();
        Flux::modal('create-borrowing')->close();
        $this->form->borrowed_at = now()->toDateString();
        $this->form->due_date = now()->addDays(7)->toDateString();
        $this->dispatch('borrowing-created', message: 'Peminjaman berhasil dicatat & stok buku dikurangi!');
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->form->reset();
        $this->form->borrowed_at = now()->toDateString();
        $this->form->due_date = now()->addDays(7)->toDateString();
    }
};
?>

<div>
    <flux:modal name="create-borrowing" class="md:w-[500px]" x-on:close="$wire.resetForm()">
        <form class="space-y-6" wire:submit.prevent="save">
            <div class="space-y-1">
                <flux:heading size="lg">Catat Peminjaman Buku</flux:heading>
                <flux:text class="text-zinc-500 dark:text-zinc-400">Stok buku akan otomatis berkurang saat disimpan
                </flux:text>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <flux:select label="Pilih Buku" wire:model="form.book_id" placeholder="Pilih buku yang tersedia...">
                        @foreach ($this->availableBooks as $book)
                            <flux:select.option value="{{ $book->id }}">
                                {{ $book->title }} (Stok: {{ $book->stock }})
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <flux:input label="Nama Peminjam" placeholder="Nama lengkap peminjam" wire:model="form.borrower_name" />

                <flux:input label="No. HP / Kelas (Opsional)" placeholder="0812... / XII RPL 1"
                    wire:model="form.borrower_phone" />

                <flux:input label="Jumlah Pinjam" type="number" min="1" wire:model="form.quantity" />

                <flux:input label="Tanggal Pinjam" type="date" wire:model="form.borrowed_at" />

                <div class="sm:col-span-2">
                    <flux:input label="Batas Pengembalian (Jatuh Tempo)" type="date" wire:model="form.due_date" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-zinc-200 dark:border-zinc-800">
                <flux:modal.close>
                    <flux:button variant="outline">Cancel</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">Simpan Peminjaman</flux:button>
            </div>
        </form>
    </flux:modal>
</div>