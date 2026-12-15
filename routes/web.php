<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jalankan auto-return peminjaman buku secara otomatis setiap jam
Schedule::command('books:auto-return')->hourly();

// Halaman Utama Katalog (Tampil untuk semua pengunjung)
Route::livewire('/', 'pages::catalog')->name('home');

// Halaman Autentikasi (Guest)
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
    Route::livewire('/register', 'pages::auth.register')->name('register');
});

// Logout untuk semua user yang login
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// Panel Khusus Admin / Petugas
Route::middleware(['auth', EnsureUserIsAdmin::class])->group(function () {
    Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('/categories', 'pages::category.index')->name('categories.index');
    Route::livewire('/books', 'pages::book.index')->name('books.index');
    Route::livewire('/borrowings', 'pages::borrowing.index')->name('borrowings.index');
});