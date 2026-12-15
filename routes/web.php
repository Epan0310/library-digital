<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman yang hanya bisa diakses jika BELUM login
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
    Route::livewire('/register', 'pages::auth.register')->name('register');
});

// Halaman yang WAJIB login untuk mengaksesnya
Route::middleware('auth')->group(function () {
    Route::livewire('/', 'pages::dashboard')->name('dashboard');
    Route::livewire('/categories', 'pages::category.index')->name('categories.index');
    Route::livewire('/books', 'pages::book.index')->name('books.index');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});