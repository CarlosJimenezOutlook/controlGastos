<?php

use App\Models\Concepto;
use App\Models\Periodo;
use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Carbon;

function crearMovimientoDePrueba(Tenant $tenant)
{
    return Tenancy::run($tenant->id, function () {
        $concepto = Concepto::create([
            'nombre' => 'Comida',
            'color' => '#FF0000',
            'tipo' => 'recurrente',
        ]);

        $periodo = Periodo::create([
            'tipo' => 'mensual',
            'fecha_inicio' => Carbon::now()->startOfMonth(),
            'fecha_fin' => Carbon::now()->endOfMonth(),
        ]);

        return $periodo->movimientos()->create([
            'concepto_id' => $concepto->id,
            'monto_planeado' => 0,
            'monto_abonado' => 0,
        ]);
    });
}

test('los totales del movimiento se recalculan al agregar detalles', function () {
    $tenant = Tenant::factory()->create();
    $movimiento = crearMovimientoDePrueba($tenant);

    Tenancy::run($tenant->id, function () use ($movimiento) {
        $movimiento->detalles()->create(['monto' => 1000, 'abonado' => 400, 'fecha' => now()]);
        $movimiento->detalles()->create(['monto' => 500, 'abonado' => 0, 'fecha' => now()]);
    });

    $movimiento->refresh();

    expect((float) $movimiento->monto_planeado)->toBe(1500.0);
    expect((float) $movimiento->monto_abonado)->toBe(400.0);
    expect((float) $movimiento->pendiente)->toBe(1100.0);
});

test('los totales del movimiento se recalculan al eliminar un detalle', function () {
    $tenant = Tenant::factory()->create();
    $movimiento = crearMovimientoDePrueba($tenant);

    $detalle = Tenancy::run($tenant->id, fn () => $movimiento->detalles()->create([
        'monto' => 1000, 'abonado' => 1000, 'fecha' => now(),
    ]));

    Tenancy::run($tenant->id, fn () => $movimiento->detalles()->create([
        'monto' => 300, 'abonado' => 0, 'fecha' => now(),
    ]));

    Tenancy::run($tenant->id, fn () => $detalle->delete());

    $movimiento->refresh();

    expect((float) $movimiento->monto_planeado)->toBe(300.0);
    expect((float) $movimiento->monto_abonado)->toBe(0.0);
});
