<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Book;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    public ?int $bookId = null;
    public string $bookTitle = '';

    #[On('confirm-delete-book')]
    public function confirmDelete($id)
    {
        $book = Book::findOrFail($id);
        $this->bookId = $book->id;
        $this->bookTitle = $book->title;
        Flux::modal('delete-book')->show();
    }

    public function delete()
    {
        if ($this->bookId) {
            $book = Book::find($this->bookId);
            if ($book) {
                if ($book->cover_path) {
                    Storage::disk('public')->delete($book->cover_path);
                }
                $book->delete();
            }
        }

        Flux::modal('delete-book')->close();
        $this->dispatch('book-deleted', message: 'Book deleted successfully!');
    }
};
?>

<div>
    <flux:modal name="delete-book" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Delete Book?</flux:heading>
                <flux:subheading class="mt-2">
                    Are you sure you want to delete <strong>{{ $bookTitle }}</strong>? This action cannot be undone.
                </flux:subheading>
            </div>

            <div class="flex gap-2 justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="delete">Delete Book</flux:button>
            </div>
        </div>
    </flux:modal>
</div>