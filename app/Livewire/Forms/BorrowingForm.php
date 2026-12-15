<?php

namespace App\Livewire\Forms;

use App\Models\Book;
use App\Models\Borrowing;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

class BorrowingForm extends Form
{
    public string $book_id = '';
    public string $borrower_name = '';
    public ?string $borrower_phone = '';
    public int $quantity = 1;
    public string $borrowed_at = '';
    public string $due_date = '';

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'exists:books,id'],
            'borrower_name' => ['required', 'string', 'min:3', 'max:255'],
            'borrower_phone' => ['nullable', 'string', 'max:20'],
            'quantity' => ['required', 'integer', 'min:1'],
            'borrowed_at' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:borrowed_at'],
        ];
    }

    public function store(): void
    {
        $this->validate();

        $book = Book::findOrFail($this->book_id);

        if ($this->quantity > $book->stock) {
            throw ValidationException::withMessages([
                'form.quantity' => "Stok buku tidak mencukupi (tersedia: {$book->stock}).",
            ]);
        }

        DB::transaction(function () use ($book) {
            Borrowing::create([
                'book_id' => $this->book_id,
                'borrower_name' => $this->borrower_name,
                'borrower_phone' => $this->borrower_phone ?: null,
                'quantity' => $this->quantity,
                'borrowed_at' => $this->borrowed_at,
                'due_date' => $this->due_date,
                'status' => 'borrowed',
            ]);

            $book->decrement('stock', $this->quantity);
        });

        $this->reset();
    }
}