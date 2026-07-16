<div>
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="flex justify-end">
                <button wire:click="create" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">
                    + Nuevo paquete
                </button>
            </div>

            @if ($showForm)
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Nombre</label>
                            <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('name') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Precio mensual (MXN)</label>
                            <input type="number" step="0.01" wire:model="price_monthly" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('price_monthly') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Usuarios máximos</label>
                            <input type="number" wire:model="max_users" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('max_users') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Stripe Price ID (opcional)</label>
                            <input type="text" wire:model="stripe_price_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="checkbox" wire:model="is_active" id="is_active">
                            <label for="is_active" class="text-sm text-gray-700">Activo</label>
                        </div>

                        <div class="sm:col-span-2 flex gap-2 justify-end">
                            <button type="button" wire:click="cancel" class="px-4 py-2 border rounded-md text-sm">Cancelar</button>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm">Guardar</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                        <tr>
                            <th class="px-4 py-2">Nombre</th>
                            <th class="px-4 py-2">Precio</th>
                            <th class="px-4 py-2">Usuarios max.</th>
                            <th class="px-4 py-2">Activo</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($packages as $package)
                            <tr>
                                <td class="px-4 py-2">{{ $package->name }}</td>
                                <td class="px-4 py-2">${{ number_format($package->price_monthly, 2) }}/mes</td>
                                <td class="px-4 py-2">{{ $package->max_users }}</td>
                                <td class="px-4 py-2">{{ $package->is_active ? 'Sí' : 'No' }}</td>
                                <td class="px-4 py-2 text-right space-x-2">
                                    <button wire:click="edit({{ $package->id }})" class="text-indigo-600">Editar</button>
                                    <button wire:click="delete({{ $package->id }})" wire:confirm="¿Eliminar este paquete?" class="text-red-600">Eliminar</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
