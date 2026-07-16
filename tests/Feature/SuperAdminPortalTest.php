<?php

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\Packages;
use App\Models\Package;
use App\Models\SuperAdmin;
use App\Models\Tenant;
use App\Models\User;
use Livewire\Livewire;
use Livewire\Volt\Volt;

test('un super admin puede iniciar sesion y llegar al dashboard', function () {
    $superAdmin = SuperAdmin::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $superAdmin->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($superAdmin, 'super_admin');
});

test('un usuario de tenant no puede acceder al portal de super admin', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->for($tenant)->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.login'));
});

test('un super admin no puede acceder a las rutas del tenant', function () {
    $superAdmin = SuperAdmin::factory()->create();

    $this->actingAs($superAdmin, 'super_admin')
        ->get(route('periodos.index'))
        ->assertRedirect(route('login'));
});

test('un super admin puede suspender y reactivar un tenant', function () {
    $superAdmin = SuperAdmin::factory()->create();
    $tenant = Tenant::factory()->create(['status' => 'active']);

    $this->actingAs($superAdmin, 'super_admin');

    Livewire::test(Dashboard::class)->call('alternarSuspension', $tenant->id);
    expect($tenant->fresh()->status)->toBe('suspended');

    Livewire::test(Dashboard::class)->call('alternarSuspension', $tenant->id);
    expect($tenant->fresh()->status)->toBe('active');
});

test('los usuarios de un tenant suspendido no pueden iniciar sesion', function () {
    $tenant = Tenant::factory()->create(['status' => 'suspended']);
    $user = User::factory()->for($tenant)->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password');

    $component->call('login');

    $component->assertHasErrors();
    $this->assertGuest();
});

test('un super admin puede crear, editar y eliminar paquetes', function () {
    $superAdmin = SuperAdmin::factory()->create();
    $this->actingAs($superAdmin, 'super_admin');

    Livewire::test(Packages::class)
        ->set('name', 'Premium')
        ->set('price_monthly', '499.00')
        ->set('max_users', 20)
        ->call('save')
        ->assertHasNoErrors();

    $package = Package::where('name', 'Premium')->first();
    expect($package)->not->toBeNull();
    expect($package->max_users)->toBe(20);

    Livewire::test(Packages::class)
        ->call('edit', $package->id)
        ->set('max_users', 25)
        ->call('save');

    expect($package->fresh()->max_users)->toBe(25);

    Livewire::test(Packages::class)->call('delete', $package->id);
    expect(Package::find($package->id))->toBeNull();
});

test('asignar un paquete a un tenant lo refleja en el listado', function () {
    $superAdmin = SuperAdmin::factory()->create();
    $tenant = Tenant::factory()->create();
    $package = Package::factory()->create();

    $this->actingAs($superAdmin, 'super_admin');

    Livewire::test(Dashboard::class)->call('asignarPaquete', $tenant->id, (string) $package->id);

    expect($tenant->fresh()->current_package_id)->toBe($package->id);
});
