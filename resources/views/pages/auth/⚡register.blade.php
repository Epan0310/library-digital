<?php

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

new #[Layout('layouts.auth')]
    class extends Component {
    #[Rule('required|string|max:255')]
    public string $name = '';

    #[Rule('required|string|email|max:255|unique:users,email')]
    public string $email = '';

    #[Rule('required|string|min:8|confirmed')]
    public string $password = '';

    public string $password_confirmation = '';

    public function register()
    {
        $this->validate();

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
        ]);

        Auth::login($user);
        session()->regenerate();

        return $this->redirect(route('categories.index'), navigate: true);
    }
};
?>

<form wire:submit="register" class="space-y-5">
    <div>
        <flux:heading size="lg">Create an account</flux:heading>
        <flux:subheading>Register to access Library Digital.</flux:subheading>
    </div>

    <flux:input wire:model="name" label="Full Name" placeholder="e.g., Budi Santoso" />

    <flux:input wire:model="email" type="email" label="Email Address" placeholder="you@example.com" />

    <flux:input wire:model="password" type="password" label="Password" placeholder="Minimum 8 characters" viewable />

    <flux:input wire:model="password_confirmation" type="password" label="Confirm Password"
        placeholder="Repeat your password" viewable />

    <flux:button type="submit" variant="primary" class="w-full">Register</flux:button>

    <div class="text-center text-sm text-zinc-500 dark:text-zinc-400">
        Already have an account?
        <flux:link href="{{ route('login') }}" wire:navigate>Sign in</flux:link>
    </div>
</form>