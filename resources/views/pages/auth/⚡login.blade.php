<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Illuminate\Support\Facades\Auth;

new #[Layout('layouts.auth')]
    class extends Component {
    #[Rule('required|email')]
    public string $email = '';

    #[Rule('required')]
    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate();

        if (!Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->addError('email', 'Email atau password yang kamu masukkan salah.');
            return;
        }

        session()->regenerate();

        $defaultRoute = Auth::user()->isAdmin() ? route('dashboard') : route('home');

        return $this->redirectIntended($defaultRoute, navigate: true);
    }
};
?>

<form wire:submit="login" class="space-y-5">
    <div>
        <flux:heading size="lg">Welcome back</flux:heading>
        <flux:subheading>Masuk untuk meminjam buku atau mengelola perpustakaan.</flux:subheading>
    </div>

    <flux:input wire:model="email" type="email" label="Email Address" placeholder="you@example.com" />

    <flux:input wire:model="password" type="password" label="Password" placeholder="••••••••" viewable />

    <flux:checkbox wire:model="remember" label="Remember me" />

    <flux:button type="submit" variant="primary" class="w-full">Sign In</flux:button>

    <div class="text-center text-sm text-zinc-500 dark:text-zinc-400 space-y-2">
        <div>
            Don't have an account?
            <flux:link href="{{ route('register') }}" wire:navigate>Register</flux:link>
        </div>
        <div>
            <flux:link href="{{ route('home') }}" wire:navigate class="text-xs">← Kembali ke Katalog</flux:link>
        </div>
    </div>
</form>