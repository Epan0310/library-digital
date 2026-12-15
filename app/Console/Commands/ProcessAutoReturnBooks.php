<?php

namespace App\Console\Commands;

use App\Models\Borrowing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessAutoReturnBooks extends Command
{
    /**
     * Nama dan signature perintah artisan.
     */
    protected $signature = 'books:auto-return';

    /**
     * Deskripsi perintah artisan.
     */
    protected $description = 'Mengembalikan buku secara otomatis dan memulihkan stok jika melewati batas waktu peminjaman';

    /**
     * Eksekusi command.
     */
    public function handle(): int
    {
        $expiredBorrowings = Borrowing::with('book')
            ->where('status', 'borrowed')
            ->where('due_date', '<=', now())
            ->get();

        if ($expiredBorrowings->isEmpty()) {
            $this->info('Tidak ada peminjaman yang melewati tenggat waktu saat ini.');
            return self::SUCCESS;
        }

        $count = 0;

        foreach ($expiredBorrowings as $item) {
            DB::transaction(function () use ($item, &$count) {
                $item->update([
                    'status' => 'returned',
                    'returned_at' => now(),
                ]);

                $item->book?->increment('stock', $item->quantity);
                $count++;
            });
        }

        $this->info("Berhasil mengembalikan otomatis {$count} transaksi peminjaman yang melewati tenggat.");

        return self::SUCCESS;
    }
}