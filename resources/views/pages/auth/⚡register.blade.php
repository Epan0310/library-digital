<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

new #[Layout('layouts.auth')]
    class extends Component {
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function register()
    {
        // Ubah email ke huruf kecil semua sebelum validasi
        $this->email = strtolower(trim($this->email));

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan langsung login menggunakan akun tersebut.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'role' => 'member',
        ]);

        Auth::login($user);
        session()->regenerate();

        return $this->redirect(route('home'), navigate: true);
    }
};
?>

<form wire:submit="register" class="space-y-5">
    <div>
        <flux:heading size="lg">Create an account</flux:heading>
        <flux:subheading>Daftar untuk meminjam buku di Library Digital.</flux:subheading>
    </div>

    <flux:input wire:model="name" label="Full Name" placeholder="e.g., Budi Santoso" />

    <flux:input wire:model="email" type="email" label="Email Address" placeholder="you@example.com" />

    <flux:input wire:model="password" type="password" label="Password" placeholder="Minimum 8 characters" viewable />

    <flux:input wire:model="password_confirmation" type="password" label="Confirm Password"
        placeholder="Repeat your password" viewable />

    <flux:button type="submit" variant="primary" class="w-full">Register</flux:button>

    <div class="text-center text-sm text-zinc-500 dark:text-zinc-400 space-y-2">
        <div>
            Already have an account?
            <flux:link href="{{ route('login') }}" wire:navigate>Sign in</flux:link>
        </div>
        <div>
            <flux:link href="{{ route('home') }}" wire:navigate class="text-xs">← Kembali ke Katalog</flux:link>
        </div>
    </div>
</form>