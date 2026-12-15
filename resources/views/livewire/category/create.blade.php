<?php

use Livewire\Component;
use App\Livewire\Forms\CategoryForm;
use Flux\Flux;

new class extends Component {
    public CategoryForm $form;

    public function save()
    {
        $this->form->store();

        $this->dispatch('category-created', message: 'Category created successfully!');

        Flux::modal('create-category')->close();
    }

    public function resetForm()
    {
        $this->form->reset();
        $this->form->resetValidation();
    }
};
?>

<div>
    <flux:modal name="create-category" class="md:w-150" x-on:close="$wire.resetForm()">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">Create Category</flux:heading>
                <flux:subheading>Add a new category to your library.</flux:subheading>
            </div>

            <flux:input wire:model="form.name" label="Name" placeholder="e.g., Fiction, Science" />

            <flux:textarea wire:model="form.description" label="Description"
                placeholder="Category description (optional)" />

            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">Create</flux:button>
            </div>
        </form>
    </flux:modal>
</div>