<?php

namespace App\Livewire;

use App\Exceptions\AiNotConfiguredException;
use App\Models\CatalogoIngreso;
use App\Models\Concepto;
use App\Models\Escenario;
use App\Models\IngresoPeriodo;
use App\Models\Movimiento;
use App\Models\Periodo;
use App\Services\Ai\AllocationAdvisor;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
class PeriodoShow extends Component
{
    public Periodo $periodo;

    public ?string $drillType = null; // 'movimiento' | 'ingreso'

    public ?int $drillId = null;

    public string $nuevoMonto = '';

    public string $nuevoAbonado = '';

    public string $nuevaFecha = '';

    public string $nuevaNota = '';

    public ?int $conceptoVariableSeleccionado = null;

    public ?int $catalogoIngresoVariableSeleccionado = null;

    public function mount(Periodo $periodo): void
    {
        $this->periodo = $periodo;
        $this->nuevaFecha = now()->toDateString();
    }

    public function render()
    {
        $this->periodo->load(['movimientos.concepto', 'ingresos.catalogoIngreso']);

        return view('livewire.periodo-show', [
            'conceptosDisponibles' => Concepto::query()
                ->where('tipo', 'variable')
                ->where('is_active', true)
                ->whereNotIn('id', $this->periodo->movimientos->pluck('concepto_id'))
                ->orderBy('nombre')
                ->get(),
            'ingresosDisponibles' => CatalogoIngreso::query()
                ->where('tipo', 'variable')
                ->where('is_active', true)
                ->whereNotIn('id', $this->periodo->ingresos->pluck('ingreso_catalogo_id'))
                ->orderBy('nombre')
                ->get(),
            'escenarios' => $this->periodo->escenarios()->with('creadoPor')->orderByDesc('created_at')->get(),
        ]);
    }

    public function generarEscenario(): void
    {
        $this->authorizeEdit();

        try {
            app(AllocationAdvisor::class)->generar($this->periodo, auth()->user());
        } catch (AiNotConfiguredException $e) {
            $this->addError('escenario', $e->getMessage());
        } catch (Throwable $e) {
            $this->addError('escenario', 'No se pudo generar la sugerencia de IA: '.$e->getMessage());
        }
    }

    public function aplicarEscenario(int $escenarioId): void
    {
        $this->authorizeEdit();

        $escenario = Escenario::where('periodo_id', $this->periodo->id)->findOrFail($escenarioId);

        app(AllocationAdvisor::class)->aplicar($escenario);

        $this->periodo->refresh();
    }

    public function descartarEscenario(int $escenarioId): void
    {
        $this->authorizeEdit();

        Escenario::where('periodo_id', $this->periodo->id)->findOrFail($escenarioId)->update(['status' => 'discarded']);
    }

    public function agregarConceptoVariable(): void
    {
        $this->authorizeEdit();

        if (! $this->conceptoVariableSeleccionado) {
            return;
        }

        Movimiento::firstOrCreate([
            'periodo_id' => $this->periodo->id,
            'concepto_id' => $this->conceptoVariableSeleccionado,
        ], ['monto_planeado' => 0, 'monto_abonado' => 0]);

        $this->conceptoVariableSeleccionado = null;
        $this->periodo->refresh();
    }

    public function agregarIngresoVariable(): void
    {
        $this->authorizeEdit();

        if (! $this->catalogoIngresoVariableSeleccionado) {
            return;
        }

        IngresoPeriodo::firstOrCreate([
            'periodo_id' => $this->periodo->id,
            'ingreso_catalogo_id' => $this->catalogoIngresoVariableSeleccionado,
        ], ['monto_ingreso' => 0]);

        $this->catalogoIngresoVariableSeleccionado = null;
        $this->periodo->refresh();
    }

    public function openDrillDown(string $type, int $id): void
    {
        $this->drillType = $type;
        $this->drillId = $id;
        $this->resetDetalleForm();
    }

    public function closeDrillDown(): void
    {
        $this->drillType = null;
        $this->drillId = null;
        $this->resetDetalleForm();
    }

    public function getDrillDetallesProperty()
    {
        if (! $this->drillType || ! $this->drillId) {
            return collect();
        }

        if ($this->drillType === 'movimiento') {
            return Movimiento::findOrFail($this->drillId)->detalles()->orderByDesc('fecha')->get();
        }

        return IngresoPeriodo::findOrFail($this->drillId)->detalles()->orderByDesc('fecha')->get();
    }

    public function addDetalle(): void
    {
        $this->authorizeEdit();

        $data = $this->validateDetalle();

        if ($this->drillType === 'movimiento') {
            Movimiento::findOrFail($this->drillId)->detalles()->create([
                'monto' => $data['nuevoMonto'],
                'abonado' => $data['nuevoAbonado'] ?: 0,
                'fecha' => $data['nuevaFecha'],
                'nota' => $data['nuevaNota'],
            ]);
        } else {
            IngresoPeriodo::findOrFail($this->drillId)->detalles()->create([
                'monto' => $data['nuevoMonto'],
                'fecha' => $data['nuevaFecha'],
                'nota' => $data['nuevaNota'],
            ]);
        }

        $this->resetDetalleForm();
        $this->periodo->refresh();
    }

    public function deleteDetalle(int $detalleId): void
    {
        $this->authorizeEdit();

        if ($this->drillType === 'movimiento') {
            \App\Models\MovimientoDetalle::findOrFail($detalleId)->delete();
        } else {
            \App\Models\IngresoDetalle::findOrFail($detalleId)->delete();
        }

        $this->periodo->refresh();
    }

    protected function validateDetalle(): array
    {
        return $this->validate([
            'nuevoMonto' => 'required|numeric|min:0',
            'nuevoAbonado' => 'nullable|numeric|min:0',
            'nuevaFecha' => 'required|date',
            'nuevaNota' => 'nullable|string|max:255',
        ]);
    }

    protected function resetDetalleForm(): void
    {
        $this->reset(['nuevoMonto', 'nuevoAbonado', 'nuevaNota']);
        $this->nuevaFecha = now()->toDateString();
        $this->resetValidation();
    }

    protected function authorizeEdit(): void
    {
        abort_unless(auth()->user()->canEdit(), 403);
    }
}
