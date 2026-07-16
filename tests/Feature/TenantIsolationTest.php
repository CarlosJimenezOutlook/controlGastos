<?php

use App\Models\Concepto;
use App\Models\Periodo;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\CurrentTenant;
use App\Support\Tenancy\Tenancy;
use Livewire\Volt\Volt;

test('un tenant no puede ver los conceptos de otro tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $conceptoA = Tenancy::run($tenantA->id, fn () => Concepto::create([
        'nombre' => 'Renta',
        'color' => '#FF0000',
        'tipo' => 'recurrente',
    ]));

    Tenancy::run($tenantB->id, fn () => Concepto::create([
        'nombre' => 'Luz',
        'color' => '#00FF00',
        'tipo' => 'recurrente',
    ]));

    $visibleParaB = Tenancy::run($tenantB->id, fn () => Concepto::pluck('nombre')->all());

    expect($visibleParaB)->toBe(['Luz']);

    $visibleParaA = Tenancy::run($tenantA->id, fn () => Concepto::find($conceptoA->id));
    expect($visibleParaA)->not->toBeNull();

    $intentoCruzado = Tenancy::run($tenantB->id, fn () => Concepto::find($conceptoA->id));
    expect($intentoCruzado)->toBeNull();
});

test('consultar un modelo tenant-scoped sin contexto activo lanza una excepcion', function () {
    app(CurrentTenant::class)->clear();

    expect(fn () => Concepto::all())->toThrow(App\Exceptions\TenantContextNotSetException::class);
});

test('el login de un usuario funciona sin necesitar contexto de tenant activo', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->for($tenant)->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password');

    $component->call('login');

    $component->assertHasNoErrors()->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
});

test('el middleware tenant fija el contexto correcto tras autenticarse', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->for($tenant)->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk();
});
