<?php

namespace App\Livewire\Admin;

use App\Models\Package;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['header' => 'Tenants'])]
class Dashboard extends Component
{
    public string $search = '';

    public function render()
    {
        return view('livewire.admin.dashboard', [
            'tenants' => Tenant::query()
                ->withCount('users')
                ->with('package')
                ->when($this->search, fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
                ->orderBy('name')
                ->get(),
            'packages' => Package::query()->where('is_active', true)->orderBy('orden')->get(),
        ]);
    }

    public function alternarSuspension(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);

        $tenant->update([
            'status' => $tenant->isSuspended() ? 'active' : 'suspended',
        ]);
    }

    public function asignarPaquete(int $tenantId, string $packageId): void
    {
        Tenant::findOrFail($tenantId)->update([
            'current_package_id' => $packageId === '' ? null : (int) $packageId,
        ]);
    }
}
