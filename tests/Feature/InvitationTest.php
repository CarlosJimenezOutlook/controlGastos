<?php

use App\Livewire\AcceptInvitation;
use App\Livewire\Usuarios;
use App\Mail\TenantInvitationMail;
use App\Models\Invitation;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Livewire\Volt\Volt;

test('un admin puede invitar a un nuevo usuario y se envia el correo', function () {
    Mail::fake();

    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);

    $this->actingAs($admin);

    Livewire::test(Usuarios::class)
        ->set('email', 'nuevo@example.com')
        ->set('role', 'editor')
        ->call('invitar')
        ->assertHasNoErrors();

    $invitation = Invitation::where('tenant_id', $tenant->id)->where('email', 'nuevo@example.com')->first();

    expect($invitation)->not->toBeNull();
    expect($invitation->role)->toBe('editor');

    Mail::assertSent(TenantInvitationMail::class, fn ($mail) => $mail->invitation->id === $invitation->id);
});

test('un editor no puede invitar usuarios', function () {
    $tenant = Tenant::factory()->create();
    $editor = User::factory()->for($tenant)->create(['role' => 'editor']);

    $this->actingAs($editor);

    Livewire::test(Usuarios::class)->assertForbidden();
});

test('aceptar una invitacion valida crea el usuario con el rol invitado y autentica', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);

    $invitation = Invitation::create([
        'tenant_id' => $tenant->id,
        'email' => 'invitado@example.com',
        'role' => 'viewer',
        'token' => Invitation::generateToken(),
        'invited_by' => $admin->id,
        'expires_at' => now()->addDays(7),
    ]);

    Livewire::test(AcceptInvitation::class, ['token' => $invitation->token])
        ->set('name', 'Nuevo Usuario')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('aceptar');

    $usuario = User::where('email', 'invitado@example.com')->first();

    expect($usuario)->not->toBeNull();
    expect($usuario->role)->toBe('viewer');
    expect($usuario->tenant_id)->toBe($tenant->id);

    $this->assertAuthenticatedAs($usuario);
    expect($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('una invitacion expirada o ya usada no permite crear la cuenta', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);

    $invitation = Invitation::create([
        'tenant_id' => $tenant->id,
        'email' => 'vencido@example.com',
        'role' => 'viewer',
        'token' => Invitation::generateToken(),
        'invited_by' => $admin->id,
        'expires_at' => now()->subDay(),
    ]);

    Livewire::test(AcceptInvitation::class, ['token' => $invitation->token])
        ->assertSet('invalida', true);

    expect(User::where('email', 'vencido@example.com')->exists())->toBeFalse();
});

test('no se puede desactivar al unico administrador activo', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);
    $otroAdmin = User::factory()->for($tenant)->create(['role' => 'admin']);

    $this->actingAs($admin);

    // Con dos admins activos, sí se puede desactivar uno de ellos (no el que actúa).
    Livewire::test(Usuarios::class)->call('alternarActivo', $otroAdmin->id);
    expect($otroAdmin->fresh()->is_active)->toBeFalse();

    // Ahora $admin es el único admin activo: no debe poder desactivarse a sí mismo,
    // ni (si lo intentara alguien más) desactivar al último admin restante.
    Livewire::test(Usuarios::class)->call('alternarActivo', $admin->id);
    expect($admin->fresh()->is_active)->toBeTrue();
});

test('no se puede quitarle el rol de admin al unico administrador activo', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);

    $this->actingAs($admin);

    Livewire::test(Usuarios::class)
        ->call('cambiarRol', $admin->id, 'editor')
        ->assertHasErrors('role');

    expect($admin->fresh()->role)->toBe('admin');
});

test('un usuario inactivo no puede iniciar sesion', function () {
    $tenant = Tenant::factory()->create();
    $usuario = User::factory()->for($tenant)->create(['is_active' => false]);

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $usuario->email)
        ->set('form.password', 'password');

    $component->call('login');

    $component->assertHasErrors();
    $this->assertGuest();
});
