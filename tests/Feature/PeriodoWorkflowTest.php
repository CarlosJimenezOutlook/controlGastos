<?php

use App\Models\CatalogoIngreso;
use App\Models\Concepto;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PeriodoGenerator;
use App\Support\Tenancy\Tenancy;
use Livewire\Livewire;

function crearAdminConDatosDemo(): array
{
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);

    Tenancy::run($tenant->id, function () {
        Concepto::create(['nombre' => 'Renta', 'color' => '#FF0000', 'tipo' => 'recurrente', 'monto_default' => 1000]);
        Concepto::create(['nombre' => 'Gas moto', 'color' => '#123456', 'tipo' => 'variable']);
        CatalogoIngreso::create(['nombre' => 'Sueldo', 'color' => '#0000FF', 'tipo' => 'recurrente', 'monto_default' => 5000]);
    });

    return [$tenant, $admin];
}

test('las paginas principales cargan correctamente para un admin autenticado', function () {
    [$tenant, $admin] = crearAdminConDatosDemo();

    $this->actingAs($admin);

    $this->get(route('conceptos.index'))->assertOk()->assertSee('Renta');
    $this->get(route('catalogo-ingresos.index'))->assertOk()->assertSee('Sueldo');
    $this->get(route('periodos.index'))->assertOk();
});

test('crear un periodo genera automaticamente los movimientos recurrentes', function () {
    [$tenant, $admin] = crearAdminConDatosDemo();

    $periodo = Tenancy::run($tenant->id, function () {
        $periodo = \App\Models\Periodo::create([
            'tipo' => 'mensual',
            'fecha_inicio' => now()->startOfMonth(),
            'fecha_fin' => now()->endOfMonth(),
        ]);

        app(PeriodoGenerator::class)->generate($periodo);

        return $periodo;
    });

    $this->actingAs($admin);

    $response = $this->get(route('periodos.show', $periodo));
    $response->assertOk();
    $response->assertSee('Renta');
    $response->assertSee('Sueldo');

    Tenancy::run($tenant->id, function () use ($periodo) {
        expect($periodo->movimientos()->count())->toBe(1); // solo el recurrente
        expect($periodo->ingresos()->count())->toBe(1);
    });
});

test('un viewer no puede editar conceptos', function () {
    $tenant = Tenant::factory()->create();
    $viewer = User::factory()->for($tenant)->create(['role' => 'viewer']);

    $this->actingAs($viewer);

    Tenancy::run($tenant->id, function () {
        Livewire::test(\App\Livewire\Conceptos::class)
            ->call('create')
            ->assertForbidden();
    });
});
