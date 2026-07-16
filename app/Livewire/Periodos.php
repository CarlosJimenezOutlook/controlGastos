<?php

namespace App\Livewire;

use App\Models\Periodo;
use App\Services\PeriodoGenerator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app', ['header' => 'Periodos'])]
class Periodos extends Component
{
    #[Validate('required|in:semanal,quincenal,mensual')]
    public string $tipo = 'mensual';

    #[Validate('required|date')]
    public string $fecha_inicio = '';

    #[Validate('required|date|after_or_equal:fecha_inicio')]
    public string $fecha_fin = '';

    public bool $showForm = false;

    public function render()
    {
        return view('livewire.periodos', [
            'periodos' => Periodo::query()
                ->withSum('movimientos as total_planeado', 'monto_planeado')
                ->withSum('ingresos as total_ingresos', 'monto_ingreso')
                ->orderByDesc('fecha_inicio')
                ->get(),
        ]);
    }

    public function create(): void
    {
        $this->authorizeEdit();

        $this->reset(['fecha_inicio', 'fecha_fin']);
        $this->tipo = 'mensual';
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $data = $this->validate();

        $periodo = Periodo::create($data);

        app(PeriodoGenerator::class)->generate($periodo);

        // Deja lista la cadencia automática a partir de este periodo manual.
        auth()->user()->tenant->update([
            'periodo_tipo' => $periodo->tipo,
            'next_period_starts_at' => $periodo->fecha_fin->copy()->addDay(),
        ]);

        $this->reset(['fecha_inicio', 'fecha_fin']);
        $this->showForm = false;

        $this->redirectRoute('periodos.show', $periodo);
    }

    public function generarSiguiente(): void
    {
        $this->authorizeEdit();

        $periodo = app(PeriodoGenerator::class)->generateNext(auth()->user()->tenant);

        $this->redirectRoute('periodos.show', $periodo);
    }

    public function cancel(): void
    {
        $this->reset(['fecha_inicio', 'fecha_fin']);
        $this->showForm = false;
    }

    protected function authorizeEdit(): void
    {
        abort_unless(auth()->user()->canEdit(), 403);
    }
}
