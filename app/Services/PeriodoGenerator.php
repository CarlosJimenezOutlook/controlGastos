<?php

namespace App\Services;

use App\Models\CatalogoIngreso;
use App\Models\Concepto;
use App\Models\IngresoPeriodo;
use App\Models\Movimiento;
use App\Models\Periodo;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PeriodoGenerator
{
    /**
     * Crea el siguiente periodo del tenant según su cadencia configurada
     * (a partir de tenants.next_period_starts_at) y lo puebla con los
     * movimientos/ingresos recurrentes. Es el único punto de entrada usado
     * tanto por el scheduler diario como por el botón manual, para que
     * ambos compartan la misma lógica de idempotencia.
     */
    public function generateNext(Tenant $tenant): Periodo
    {
        return DB::transaction(function () use ($tenant) {
            $fechaInicio = $tenant->next_period_starts_at
                ? Carbon::parse($tenant->next_period_starts_at)
                : now()->startOfDay();

            $fechaFin = $this->calcularFechaFin($fechaInicio, $tenant->periodo_tipo);

            // No se usa firstOrCreate() aquí: su búsqueda compara el valor crudo
            // de fecha_inicio contra la cadena de fecha, pero el cast 'date' del
            // modelo persiste con el formato completo de datetime, lo que hacía
            // fallar la coincidencia y duplicaba el periodo. whereDate() sí normaliza
            // ambos lados de la comparación.
            $periodo = Periodo::query()
                ->where('tenant_id', $tenant->id)
                ->whereDate('fecha_inicio', $fechaInicio->toDateString())
                ->first();

            if (! $periodo) {
                $periodo = Periodo::create([
                    'tenant_id' => $tenant->id,
                    'fecha_inicio' => $fechaInicio->toDateString(),
                    'tipo' => $tenant->periodo_tipo,
                    'fecha_fin' => $fechaFin->toDateString(),
                ]);
            }

            $this->generate($periodo);

            $tenant->update(['next_period_starts_at' => $fechaFin->copy()->addDay()]);

            return $periodo;
        });
    }

    /**
     * Crea (de forma idempotente) los movimientos e ingresos de periodo
     * para todos los conceptos y catálogos de ingreso recurrentes activos.
     */
    public function generate(Periodo $periodo): void
    {
        DB::transaction(function () use ($periodo) {
            Concepto::query()
                ->where('tipo', 'recurrente')
                ->where('is_active', true)
                ->each(function (Concepto $concepto) use ($periodo) {
                    $movimiento = Movimiento::firstOrCreate(
                        ['periodo_id' => $periodo->id, 'concepto_id' => $concepto->id],
                        ['monto_planeado' => 0, 'monto_abonado' => 0]
                    );

                    if ($movimiento->wasRecentlyCreated && $concepto->monto_default) {
                        $movimiento->detalles()->create([
                            'monto' => $concepto->monto_default,
                            'abonado' => 0,
                            'fecha' => $periodo->fecha_inicio,
                            'nota' => 'Generado automáticamente del catálogo de rubros',
                        ]);
                    }
                });

            CatalogoIngreso::query()
                ->where('tipo', 'recurrente')
                ->where('is_active', true)
                ->each(function (CatalogoIngreso $ingreso) use ($periodo) {
                    $ingresoPeriodo = IngresoPeriodo::firstOrCreate(
                        ['periodo_id' => $periodo->id, 'ingreso_catalogo_id' => $ingreso->id],
                        ['monto_ingreso' => 0]
                    );

                    if ($ingresoPeriodo->wasRecentlyCreated && $ingreso->monto_default) {
                        $ingresoPeriodo->detalles()->create([
                            'monto' => $ingreso->monto_default,
                            'fecha' => $periodo->fecha_inicio,
                            'nota' => 'Generado automáticamente del catálogo de ingresos',
                        ]);
                    }
                });

            $periodo->update(['generated_at' => now()]);
        });
    }

    protected function calcularFechaFin(Carbon $fechaInicio, string $tipo): Carbon
    {
        return match ($tipo) {
            'semanal' => $fechaInicio->copy()->addDays(6),
            'quincenal' => $fechaInicio->copy()->addDays(14),
            default => $fechaInicio->copy()->addMonth()->subDay(),
        };
    }
}
