<?php

namespace App\Livewire\Admin;

use App\Models\Package;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.admin', ['header' => 'Paquetes'])]
class Packages extends Component
{
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|numeric|min:0')]
    public string $price_monthly = '';

    #[Validate('required|integer|min:1')]
    public int $max_users = 1;

    #[Validate('nullable|string|max:255')]
    public ?string $stripe_price_id = null;

    public bool $is_active = true;

    public bool $showForm = false;

    public function render()
    {
        return view('livewire.admin.packages', [
            'packages' => Package::query()->orderBy('orden')->orderBy('name')->get(),
        ]);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $package = Package::findOrFail($id);

        $this->editingId = $package->id;
        $this->name = $package->name;
        $this->price_monthly = $package->price_monthly;
        $this->max_users = $package->max_users;
        $this->stripe_price_id = $package->stripe_price_id;
        $this->is_active = $package->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->editingId) {
            Package::findOrFail($this->editingId)->update($data);
        } else {
            Package::create($data + [
                'slug' => Str::slug($data['name']).'-'.Str::random(6),
                'orden' => (int) Package::query()->max('orden') + 1,
            ]);
        }

        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(int $id): void
    {
        Package::findOrFail($id)->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'price_monthly', 'max_users', 'stripe_price_id', 'is_active']);
        $this->max_users = 1;
        $this->is_active = true;
        $this->resetValidation();
    }
}
