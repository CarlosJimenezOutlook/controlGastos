<?php

namespace App\Livewire;

use App\Models\CatalogoIngreso;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app', ['header' => 'Catálogo de ingresos'])]
class CatalogoIngresos extends Component
{
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $nombre = '';

    #[Validate('required|regex:/^#[0-9A-Fa-f]{6}$/')]
    public string $color = '#1F4E78';

    #[Validate('required|in:recurrente,variable')]
    public string $tipo = 'recurrente';

    #[Validate('nullable|numeric|min:0')]
    public ?string $monto_default = null;

    public bool $is_active = true;

    public bool $showForm = false;

    public function render()
    {
        return view('livewire.catalogo-ingresos', [
            'ingresos' => CatalogoIngreso::query()->orderBy('orden')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): void
    {
        $this->authorizeEdit();

        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeEdit();

        $ingreso = CatalogoIngreso::findOrFail($id);

        $this->editingId = $ingreso->id;
        $this->nombre = $ingreso->nombre;
        $this->color = $ingreso->color;
        $this->tipo = $ingreso->tipo;
        $this->monto_default = $ingreso->monto_default;
        $this->is_active = $ingreso->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $data = $this->validate();

        if ($this->editingId) {
            CatalogoIngreso::findOrFail($this->editingId)->update($data);
        } else {
            CatalogoIngreso::create($data + ['orden' => (int) CatalogoIngreso::query()->max('orden') + 1]);
        }

        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(int $id): void
    {
        $this->authorizeEdit();

        CatalogoIngreso::findOrFail($id)->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    protected function authorizeEdit(): void
    {
        abort_unless(auth()->user()->canEdit(), 403);
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'nombre', 'color', 'tipo', 'monto_default', 'is_active']);
        $this->color = '#1F4E78';
        $this->tipo = 'recurrente';
        $this->is_active = true;
        $this->resetValidation();
    }
}
