<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\Book;

new class extends Component {
    use WithPagination;

    public $sortBy = 'title';
    public $sortDirection = 'asc';
    public $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sort($column)
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    #[On('book-created')]
    #[On('book-updated')]
    #[On('book-deleted')]
    public function handleBookEvent($message = null)
    {
        if ($message) {
            session()->flash('success', $message);
        }
    }

    #[Computed]
    public function books()
    {
        return Book::query()
            ->with('category')
            ->when(
                $this->sortBy,
                fn($q) => $q->orderBy($this->sortBy, $this->sortDirection)
            )
            ->when(
                $this->search,
                fn($q) => $q->where('title', 'like', "%{$this->search}%")
                    ->orWhere('author', 'like', "%{$this->search}%")
                    ->orWhere('isbn', 'like', "%{$this->search}%")
            )
            ->paginate(5);
    }

    public function edit($id)
    {
        $this->dispatch('edit-book', id: $id);
    }
};
?>

<div class="max-w-7xl mx-auto space-y-4">
    <flux:heading size="xl" class="text-zinc-800 dark:text-white">Book</flux:heading>
    <flux:subheading size="lg" class="text-zinc-600 dark:text-zinc-400">Manage your books</flux:subheading>
    <flux:separator variant="subtle" />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <flux:modal.trigger name="create-book">
            <flux:button variant="primary" icon="plus" color="primary">Add Book</flux:button>
        </flux:modal.trigger>

        <flux:input
            wire:model.live.debounce.300ms="search"
            placeholder="Search title, author, or ISBN..."
            icon="magnifying-glass"
            class="w-full sm:w-72"
        />
    </div>

    <livewire:book.create />
    <livewire:book.edit />
    <livewire:book.delete />

    <div wire:key="flash-{{ now()->timestamp }}">
        <x-flash-message />
    </div>

    <div class="overflow-x-auto">
        <flux:table :paginate="$this->books">
            <flux:table.columns>
                <flux:table.column>Cover</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'title'" :direction="$sortDirection" wire:click="sort('title')">Title</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'author'" :direction="$sortDirection" wire:click="sort('author')">Author</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'publisher'" :direction="$sortDirection" wire:click="sort('publisher')">Publisher</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'publish_year'" :direction="$sortDirection" wire:click="sort('publish_year')">Year</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'stock'" :direction="$sortDirection" wire:click="sort('stock')">Stock</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'category_id'" :direction="$sortDirection" wire:click="sort('category_id')">Category</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">Created At</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->books as $book)
                    <flux:table.row :key="$book->id">
                        <flux:table.cell>
                            @if ($book->cover_path)
                                <img
                                    src="{{ asset('storage/' . $book->cover_path) }}"
                                    alt="{{ $book->title }}"
                                    class="w-11 h-14 object-cover rounded-md border border-zinc-200 dark:border-zinc-700"
                                >
                            @else
                                <div class="w-11 h-14 bg-zinc-100 dark:bg-zinc-800 rounded-md border border-zinc-200 dark:border-zinc-700 flex items-center justify-center text-[10px] text-zinc-400 text-center px-1">
                                    No Cover
                                </div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="font-medium text-zinc-900 dark:text-white">
                            <div>{{ $book->title }}</div>
                            <div class="text-xs text-zinc-400">ISBN: {{ $book->isbn }}</div>
                        </flux:table.cell>
                        <flux:table.cell>{{ $book->author }}</flux:table.cell>
                        <flux:table.cell class="text-zinc-500 dark:text-zinc-400">{{ $book->publisher ?? '-' }}</flux:table.cell>
                        <flux:table.cell>{{ $book->publish_year ?? '-' }}</flux:table.cell>
                        <flux:table.cell>{{ $book->stock }} / {{ $book->total_copies }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" variant="pill">{{ $book->category?->name ?? '-' }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $book->created_at->diffForHumans() }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:dropdown>
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom" />
                                <flux:menu>
                                    <flux:menu.item icon="pencil" wire:click="edit({{ $book->id }})">Edit</flux:menu.item>
                                    <flux:menu.separator />
                                    <flux:menu.item variant="danger" icon="trash"
                                        wire:click="$dispatch('confirm-delete-book', {id: {{ $book->id }}})">Delete</flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </div>
</div>