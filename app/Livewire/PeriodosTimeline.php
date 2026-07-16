<?php

namespace App\Livewire;

use App\Models\CatalogoIngreso;
use App\Models\Concepto;
use App\Models\Periodo;
use App\Services\PeriodoGenerator;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['header' => 'Línea de tiempo'])]
class PeriodosTimeline extends Component
{
    public function render()
    {
        $periodos = Periodo::query()
            ->with(['movimientos.concepto', 'ingresos.catalogoIngreso'])
            ->orderBy('fecha_inicio')
            ->get();

        $periodos->each(function (Periodo $periodo) {
            $periodo->movimientosPorConcepto = $periodo->movimientos->keyBy('concepto_id');
            $periodo->ingresosPorCatalogo = $periodo->ingresos->keyBy('ingreso_catalogo_id');
        });

        return view('livewire.periodos-timeline', [
            'periodos' => $periodos,
            'conceptos' => Concepto::query()->where('is_active', true)->orderBy('orden')->get(),
            'catalogoIngresos' => CatalogoIngreso::query()->where('is_active', true)->orderBy('orden')->get(),
        ]);
    }

    public function generarSiguiente(): void
    {
        abort_unless(auth()->user()->canEdit(), 403);

        app(PeriodoGenerator::class)->generateNext(auth()->user()->tenant);
    }
}
