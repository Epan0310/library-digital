<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Borrowing extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'book_id',
        'borrower_name',
        'borrower_phone',
        'quantity',
        'borrowed_at',
        'due_date',
        'returned_at',
        'status',
    ];

    protected $casts = [
        'borrowed_at' => 'datetime',
        'due_date' => 'datetime',
        'returned_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Borrowing $borrowing) {
            if (empty($borrowing->booking_code)) {
                $borrowing->booking_code = 'BKG-' . strtoupper(Str::random(5));
            }
        });
    }

    /**
     * Otomatis mengembalikan buku yang melewati deadline & menambah stok kembali.
     */
    public static function processAutoReturns(): void
    {
        $expired = static::with('book')
            ->where('status', 'borrowed')
            ->where('due_date', '<=', now())
            ->get();

        foreach ($expired as $item) {
            DB::transaction(function () use ($item) {
                $item->update([
                    'status' => 'returned',
                    'returned_at' => now(),
                ]);

                $item->book?->increment('stock', $item->quantity);
            });
        }
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}