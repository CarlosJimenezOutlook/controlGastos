<?php

use App\Models\CatalogoIngreso;
use App\Models\Concepto;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PeriodoGenerator;
use App\Support\Tenancy\Tenancy;
use Livewire\Livewire;

test('generateNext crea el periodo segun la cadencia y avanza next_period_starts_at', function () {
    $tenant = Tenant::factory()->create(['periodo_tipo' => 'quincenal']);
    $tenant->update(['next_period_starts_at' => '2026-01-01']);

    Tenancy::run($tenant->id, function () {
        Concepto::create(['nombre' => 'Renta', 'color' => '#FF0000', 'tipo' => 'recurrente', 'monto_default' => 1000]);
    });

    $periodo = Tenancy::run($tenant->id, fn () => app(PeriodoGenerator::class)->generateNext($tenant->fresh()));

    expect($periodo->fecha_inicio->toDateString())->toBe('2026-01-01');
    expect($periodo->fecha_fin->toDateString())->toBe('2026-01-15');
    expect($tenant->fresh()->next_period_starts_at->toDateString())->toBe('2026-01-16');

    Tenancy::run($tenant->id, function () use ($periodo) {
        expect($periodo->movimientos()->count())->toBe(1);
    });
});

test('generateNext es idempotente para el mismo periodo', function () {
    $tenant = Tenant::factory()->create(['periodo_tipo' => 'mensual']);
    $tenant->update(['next_period_starts_at' => '2026-02-01']);

    $periodo1 = Tenancy::run($tenant->id, fn () => app(PeriodoGenerator::class)->generateNext($tenant->fresh()));

    // Si se llama de nuevo sin haber avanzado next_period_starts_at manualmente,
    // debe reutilizar el mismo periodo en vez de duplicarlo.
    $tenant->fresh()->update(['next_period_starts_at' => '2026-02-01']);
    $periodo2 = Tenancy::run($tenant->id, fn () => app(PeriodoGenerator::class)->generateNext($tenant->fresh()));

    expect($periodo1->id)->toBe($periodo2->id);
});

test('la linea de tiempo muestra los periodos y permite generar el siguiente', function () {
    $tenant = Tenant::factory()->create(['periodo_tipo' => 'mensual']);
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);
    $tenant->update(['next_period_starts_at' => now()->startOfMonth()->toDateString()]);

    Tenancy::run($tenant->id, function () {
        Concepto::create(['nombre' => 'Renta', 'color' => '#FF0000', 'tipo' => 'recurrente', 'monto_default' => 1000]);
        CatalogoIngreso::create(['nombre' => 'Sueldo', 'color' => '#0000FF', 'tipo' => 'recurrente', 'monto_default' => 5000]);
    });

    $this->actingAs($admin);

    $this->get(route('periodos.timeline'))->assertOk();

    Tenancy::run($tenant->id, function () use ($tenant) {
        Livewire::test(\App\Livewire\PeriodosTimeline::class)
            ->call('generarSiguiente');

        expect($tenant->fresh()->next_period_starts_at)->not->toBeNull();
    });

    $this->get(route('periodos.timeline'))->assertOk()->assertSee('Renta')->assertSee('Sueldo');
});
