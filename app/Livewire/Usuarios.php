<?php

namespace App\Livewire;

use App\Mail\TenantInvitationMail;
use App\Models\Invitation;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app', ['header' => 'Usuarios'])]
class Usuarios extends Component
{
    #[Validate('required|email|max:255')]
    public string $email = '';

    #[Validate('required|in:admin,editor,viewer')]
    public string $role = 'viewer';

    public bool $showInviteForm = false;

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function render()
    {
        $tenantId = auth()->user()->tenant_id;

        return view('livewire.usuarios', [
            'usuarios' => User::where('tenant_id', $tenantId)->orderBy('name')->get(),
            'invitaciones' => Invitation::where('tenant_id', $tenantId)->pending()->orderByDesc('created_at')->get(),
        ]);
    }

    public function invitar(): void
    {
        $this->authorizeAdmin();

        $data = $this->validate();
        $tenant = auth()->user()->tenant;

        if (User::where('tenant_id', $tenant->id)->where('email', $data['email'])->exists()) {
            $this->addError('email', 'Ya existe un usuario con este correo en tu equipo.');

            return;
        }

        if ($tenant->package && $this->asientosOcupados($tenant) >= $tenant->package->max_users) {
            $this->addError('email', "Tu paquete ({$tenant->package->name}) permite hasta {$tenant->package->max_users} usuarios. Actualiza tu plan en Facturación para invitar a más personas.");

            return;
        }

        // Reinviar simplemente reemplaza la invitación pendiente anterior.
        Invitation::where('tenant_id', $tenant->id)->where('email', $data['email'])->delete();

        $invitation = Invitation::create([
            'tenant_id' => $tenant->id,
            'email' => $data['email'],
            'role' => $data['role'],
            'token' => Invitation::generateToken(),
            'invited_by' => auth()->id(),
            'expires_at' => now()->addDays(7),
        ]);

        Mail::to($invitation->email)->send(new TenantInvitationMail($invitation));

        $this->reset(['email', 'role']);
        $this->showInviteForm = false;
    }

    public function reenviar(int $invitationId): void
    {
        $this->authorizeAdmin();

        $invitation = Invitation::where('tenant_id', auth()->user()->tenant_id)->findOrFail($invitationId);
        $invitation->update(['expires_at' => now()->addDays(7)]);

        Mail::to($invitation->email)->send(new TenantInvitationMail($invitation));
    }

    public function cancelarInvitacion(int $invitationId): void
    {
        $this->authorizeAdmin();

        Invitation::where('tenant_id', auth()->user()->tenant_id)->findOrFail($invitationId)->delete();
    }

    public function cambiarRol(int $userId, string $nuevoRol): void
    {
        $this->authorizeAdmin();

        $usuario = User::where('tenant_id', auth()->user()->tenant_id)->findOrFail($userId);

        if ($usuario->role === 'admin' && $nuevoRol !== 'admin' && $this->esUnicoAdminActivo($usuario)) {
            $this->addError('role', 'No puedes quitarle el rol de admin: es el único administrador activo del equipo.');

            return;
        }

        $usuario->update(['role' => $nuevoRol]);
    }

    public function alternarActivo(int $userId): void
    {
        $this->authorizeAdmin();

        $usuario = User::where('tenant_id', auth()->user()->tenant_id)->findOrFail($userId);

        if ($usuario->id === auth()->id()) {
            $this->addError('usuarios', 'No puedes desactivar tu propia cuenta.');

            return;
        }

        if ($usuario->is_active && $usuario->role === 'admin' && $this->esUnicoAdminActivo($usuario)) {
            $this->addError('usuarios', 'No puedes desactivar al único administrador activo del equipo.');

            return;
        }

        $usuario->update(['is_active' => ! $usuario->is_active]);
    }

    protected function asientosOcupados(Tenant $tenant): int
    {
        $usuariosActivos = User::where('tenant_id', $tenant->id)->where('is_active', true)->count();
        $invitacionesPendientes = Invitation::where('tenant_id', $tenant->id)->pending()->count();

        return $usuariosActivos + $invitacionesPendientes;
    }

    protected function esUnicoAdminActivo(User $usuario): bool
    {
        return User::where('tenant_id', $usuario->tenant_id)
            ->where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $usuario->id)
            ->doesntExist();
    }

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }
}
