<?php

namespace App\Livewire\Forms;

use App\Models\Book;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Form;

class BookForm extends Form
{
    public string $title = '';
    public string $isbn = '';
    public string $author = '';
    public ?string $publisher = '';
    public ?string $publish_year = '';
    public string $stock = '';
    public string $category_id = '';
    public $cover_path = null;
    public string $total_copies = '';
    public ?string $description = '';

    public ?Book $book = null;

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'min:3',
                'max:255',
                Rule::unique('books', 'title')->ignore($this->book?->id),
            ],
            'isbn' => [
                'required',
                'string',
                'min:3',
                'max:13',
                Rule::unique('books', 'isbn')->ignore($this->book?->id),
            ],
            'author' => ['required', 'string', 'min:3', 'max:255'],
            'publisher' => ['nullable', 'string', 'min:3', 'max:255'],
            'publish_year' => ['nullable', 'integer', 'min:1000', 'max:9999'],
            'stock' => ['required', 'integer', 'min:0'],
            'total_copies' => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'cover_path' => ['nullable', 'image', 'max:2048'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function setBook(Book $book): void
    {
        $this->book = $book;
        $this->title = $book->title;
        $this->isbn = $book->isbn;
        $this->author = $book->author;
        $this->publisher = $book->publisher ?? '';
        $this->publish_year = $book->publish_year ? (string) $book->publish_year : '';
        $this->stock = (string) $book->stock;
        $this->total_copies = (string) $book->total_copies;
        $this->category_id = (string) $book->category_id;
        $this->cover_path = null;
        $this->description = $book->description ?? '';
    }

    public function store(): void
    {
        $this->validate();

        $coverPath = null;
        if ($this->cover_path && is_object($this->cover_path)) {
            $coverPath = $this->cover_path->store('covers', 'public');
        }

        Book::create([
            'title' => $this->title,
            'isbn' => $this->isbn,
            'author' => $this->author,
            'publisher' => $this->publisher ?: null,
            'publish_year' => $this->publish_year ?: null,
            'stock' => $this->stock,
            'total_copies' => $this->total_copies,
            'category_id' => $this->category_id,
            'cover_path' => $coverPath,
            'description' => $this->description ?: null,
        ]);

        $this->reset();
    }

    public function update(): void
    {
        $this->validate();

        $coverPath = $this->book->cover_path;
        if ($this->cover_path && is_object($this->cover_path)) {
            if ($this->book->cover_path) {
                Storage::disk('public')->delete($this->book->cover_path);
            }
            $coverPath = $this->cover_path->store('covers', 'public');
        }

        $this->book->update([
            'title' => $this->title,
            'isbn' => $this->isbn,
            'author' => $this->author,
            'publisher' => $this->publisher ?: null,
            'publish_year' => $this->publish_year ?: null,
            'stock' => $this->stock,
            'total_copies' => $this->total_copies,
            'category_id' => $this->category_id,
            'cover_path' => $coverPath,
            'description' => $this->description ?: null,
        ]);
    }
}