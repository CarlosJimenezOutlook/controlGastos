<?php

use App\Livewire\Usuarios;
use App\Listeners\SyncTenantStatusFromStripe;
use App\Models\Invitation;
use App\Models\Package;
use App\Models\Tenant;
use App\Models\User;
use Laravel\Cashier\Events\WebhookHandled;
use Laravel\Cashier\Subscription;
use Livewire\Livewire;

test('el listener de webhook sincroniza el estado del tenant desde la suscripcion de stripe', function () {
    $tenant = Tenant::factory()->create(['status' => 'trialing', 'stripe_id' => 'cus_test123']);

    Subscription::create([
        'tenant_id' => $tenant->id,
        'type' => 'default',
        'stripe_id' => 'sub_test123',
        'stripe_status' => 'active',
        'stripe_price' => 'price_test123',
    ]);

    $payload = [
        'type' => 'customer.subscription.updated',
        'data' => ['object' => ['customer' => 'cus_test123']],
    ];

    (new SyncTenantStatusFromStripe)->handle(new WebhookHandled($payload));

    expect($tenant->fresh()->status)->toBe('active');
});

test('el listener marca al tenant como past_due cuando stripe reporta un pago vencido', function () {
    $tenant = Tenant::factory()->create(['status' => 'active', 'stripe_id' => 'cus_test456']);

    Subscription::create([
        'tenant_id' => $tenant->id,
        'type' => 'default',
        'stripe_id' => 'sub_test456',
        'stripe_status' => 'past_due',
        'stripe_price' => 'price_test123',
    ]);

    $payload = [
        'type' => 'invoice.payment_failed',
        'data' => ['object' => ['customer' => 'cus_test456']],
    ];

    (new SyncTenantStatusFromStripe)->handle(new WebhookHandled($payload));

    expect($tenant->fresh()->status)->toBe('past_due');
});

test('el listener ignora eventos de clientes sin tenant asociado', function () {
    $payload = [
        'type' => 'customer.subscription.updated',
        'data' => ['object' => ['customer' => 'cus_no_existe']],
    ];

    (new SyncTenantStatusFromStripe)->handle(new WebhookHandled($payload));

    expect(true)->toBeTrue();
});

test('no se puede invitar a mas usuarios de los que permite el paquete del tenant', function () {
    $package = Package::factory()->create(['max_users' => 2]);
    $tenant = Tenant::factory()->create(['current_package_id' => $package->id]);
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);
    User::factory()->for($tenant)->create(['role' => 'editor']); // ocupa el segundo asiento

    $this->actingAs($admin);

    Livewire::test(Usuarios::class)
        ->set('email', 'nuevo@example.com')
        ->set('role', 'viewer')
        ->call('invitar')
        ->assertHasErrors('email');

    expect(Invitation::where('email', 'nuevo@example.com')->exists())->toBeFalse();
});

test('un tenant sin paquete asignado no tiene limite de asientos', function () {
    $tenant = Tenant::factory()->create(['current_package_id' => null]);
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);

    $this->actingAs($admin);

    Livewire::test(Usuarios::class)
        ->set('email', 'nuevo@example.com')
        ->set('role', 'viewer')
        ->call('invitar')
        ->assertHasNoErrors();

    expect(Invitation::where('email', 'nuevo@example.com')->exists())->toBeTrue();
});
