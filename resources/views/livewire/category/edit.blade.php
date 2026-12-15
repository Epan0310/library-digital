<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Livewire\Forms\CategoryForm;
use App\Models\Category;
use Flux\Flux;

new class extends Component {
    public CategoryForm $form;
    public ?int $deleteId = null;

    #[On('edit-category')]
    public function loadCategory($id)
    {
        $category = Category::findOrFail($id);
        $this->form->setCategory($category);

        Flux::modal('edit-category')->show();
    }

    public function update()
    {
        $this->form->update();

        $this->dispatch('category-updated', message: 'Category updated successfully!');

        Flux::modal('edit-category')->close();
    }

    #[On('confirm-delete')]
    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        Flux::modal('delete-category')->show();
    }

    public function delete()
    {
        if ($this->deleteId) {
            Category::findOrFail($this->deleteId)->delete();
            $this->deleteId = null;
            $this->dispatch('category-deleted', message: 'Category deleted successfully!');
        }

        Flux::modal('delete-category')->close();
    }

    public function resetForm()
    {
        $this->form->reset();
        $this->form->resetValidation();
    }
};
?>

<div>
    <flux:modal name="edit-category" class="md:w-150" x-on:close="$wire.resetForm()">
        <form wire:submit="update" class="space-y-6">
            <div>
                <flux:heading size="lg">Edit Category</flux:heading>
                <flux:subheading>Update category details.</flux:subheading>
            </div>

            <flux:input wire:model="form.name" label="Name" />

            <flux:textarea wire:model="form.description" label="Description" />

            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">Update</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-category" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Delete Category?</flux:heading>
                <flux:subheading>
                    <p>You're about to delete this category.</p>
                    <p>This action cannot be reversed.</p>
                </flux:subheading>
            </div>

            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button wire:click="delete" variant="danger">Delete</flux:button>
            </div>
        </div>
    </flux:modal>
</div>