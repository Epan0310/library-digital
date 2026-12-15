<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Book;
use App\Models\Category;
use App\Livewire\Forms\BookForm;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public BookForm $form;

    #[Computed]
    public function categories()
    {
        return Category::orderBy('name')->get();
    }

    #[On('edit-book')]
    public function editBook($id)
    {
        $book = Book::findOrFail($id);
        $this->form->setBook($book);
        Flux::modal('edit-book')->show();
    }

    public function updateBook()
    {
        $this->form->update();
        Flux::modal('edit-book')->close();
        $this->dispatch('book-updated', message: 'Book updated successfully!');
    }

    public function resetForm()
    {
        $this->resetValidation();
        $this->form->reset();
    }
};
?>

<div>
    <flux:modal name="edit-book" class="md:w-[540px]" x-on:close="$wire.resetForm()">
        <form class="space-y-6" wire:submit.prevent="updateBook">
            <div class="space-y-1">
                <flux:heading size="lg">Edit Book</flux:heading>
                <flux:text class="text-zinc-500 dark:text-zinc-400">Edit your book details below</flux:text>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <flux:input label="Title" placeholder="Enter book title" wire:model="form.title" />
                </div>

                <flux:input label="ISBN" placeholder="e.g., 9786020324784" wire:model="form.isbn" />

                <flux:select label="Category" wire:model="form.category_id" placeholder="Choose category...">
                    @foreach ($this->categories as $category)
                        <flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input label="Author" placeholder="Enter author name" wire:model="form.author" />

                <flux:input label="Publisher" placeholder="Enter publisher name" wire:model="form.publisher" />

                <flux:input label="Publish Year" type="number" placeholder="e.g., 2024"
                    wire:model="form.publish_year" />

                <div class="grid grid-cols-2 gap-3">
                    <flux:input label="Total Copies" type="number" placeholder="10" wire:model="form.total_copies" />
                    <flux:input label="Stock" type="number" placeholder="10" wire:model="form.stock" />
                </div>

                <div class="sm:col-span-2">
                    <flux:textarea label="Description" placeholder="Enter book synopsis or notes" rows="3"
                        wire:model="form.description" />
                </div>

                <div class="sm:col-span-2">
                    <flux:input label="Replace Cover (Optional)" wire:model="form.cover_path" type="file"
                        accept="image/*" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-zinc-200 dark:border-zinc-800">
                <flux:modal.close>
                    <flux:button variant="outline">Cancel</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">Update</flux:button>
            </div>
        </form>
    </flux:modal>
</div>