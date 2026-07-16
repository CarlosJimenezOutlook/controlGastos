<div>
    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Buscar tenant..." class="w-full sm:w-80 rounded-md border-gray-300 shadow-sm text-sm">
            </div>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                        <tr>
                            <th class="px-4 py-2">Tenant</th>
                            <th class="px-4 py-2">Estado</th>
                            <th class="px-4 py-2">Paquete</th>
                            <th class="px-4 py-2">Usuarios</th>
                            <th class="px-4 py-2">Alta</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($tenants as $tenant)
                            <tr>
                                <td class="px-4 py-2">
                                    <div class="font-medium text-gray-800">{{ $tenant->name }}</div>
                                    <div class="text-gray-400 text-xs">{{ $tenant->slug }}</div>
                                </td>
                                <td class="px-4 py-2">
                                    <span class="px-2 py-1 rounded text-xs
                                        {{ match($tenant->status) {
                                            'active' => 'bg-green-100 text-green-700',
                                            'trialing' => 'bg-blue-100 text-blue-700',
                                            'past_due' => 'bg-yellow-100 text-yellow-700',
                                            default => 'bg-red-100 text-red-700',
                                        } }}">
                                        {{ $tenant->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-2">
                                    <select wire:change="asignarPaquete({{ $tenant->id }}, $event.target.value)" class="rounded-md border-gray-300 text-sm">
                                        <option value="">Sin paquete</option>
                                        @foreach ($packages as $package)
                                            <option value="{{ $package->id }}" @selected($tenant->current_package_id === $package->id)>{{ $package->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-2">{{ $tenant->users_count }}</td>
                                <td class="px-4 py-2 text-gray-500">{{ $tenant->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-2 text-right">
                                    <button wire:click="alternarSuspension({{ $tenant->id }})"
                                            wire:confirm="¿{{ $tenant->isSuspended() ? 'Reactivar' : 'Suspender' }} este tenant?"
                                            class="text-sm {{ $tenant->isSuspended() ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $tenant->isSuspended() ? 'Reactivar' : 'Suspender' }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
