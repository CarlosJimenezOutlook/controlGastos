<?php

namespace App\Livewire;

use App\Models\Concepto;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app', ['header' => 'Rubros de gasto'])]
class Conceptos extends Component
{
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $nombre = '';

    #[Validate('required|regex:/^#[0-9A-Fa-f]{6}$/')]
    public string $color = '#2E75B6';

    #[Validate('required|in:recurrente,variable')]
    public string $tipo = 'recurrente';

    #[Validate('nullable|numeric|min:0')]
    public ?string $monto_default = null;

    #[Validate('nullable|integer|min:1|max:365')]
    public ?int $plazo_maximo_dias = null;

    public bool $is_active = true;

    public bool $showForm = false;

    public function render()
    {
        return view('livewire.conceptos', [
            'conceptos' => Concepto::query()->orderBy('orden')->orderBy('nombre')->get(),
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

        $concepto = Concepto::findOrFail($id);

        $this->editingId = $concepto->id;
        $this->nombre = $concepto->nombre;
        $this->color = $concepto->color;
        $this->tipo = $concepto->tipo;
        $this->monto_default = $concepto->monto_default;
        $this->plazo_maximo_dias = $concepto->plazo_maximo_dias;
        $this->is_active = $concepto->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $data = $this->validate();

        if ($this->editingId) {
            Concepto::findOrFail($this->editingId)->update($data);
        } else {
            Concepto::create($data + ['orden' => (int) Concepto::query()->max('orden') + 1]);
        }

        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(int $id): void
    {
        $this->authorizeEdit();

        Concepto::findOrFail($id)->delete();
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
        $this->reset(['editingId', 'nombre', 'color', 'tipo', 'monto_default', 'plazo_maximo_dias', 'is_active']);
        $this->color = '#2E75B6';
        $this->tipo = 'recurrente';
        $this->is_active = true;
        $this->resetValidation();
    }
}
