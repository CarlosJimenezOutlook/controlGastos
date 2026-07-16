<div>
    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (auth()->user()->canEdit())
                <div class="flex justify-end">
                    <button wire:click="create" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">
                        + Nuevo rubro
                    </button>
                </div>
            @endif

            @if ($showForm)
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nombre</label>
                            <input type="text" wire:model="nombre" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('nombre') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Color</label>
                            <div class="flex items-center gap-2 mt-1">
                                <input type="color" wire:model="color" class="h-9 w-14 rounded border-gray-300">
                                <input type="text" wire:model="color" class="block w-full rounded-md border-gray-300 shadow-sm">
                            </div>
                            @error('color') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Tipo</label>
                            <select wire:model="tipo" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="recurrente">Recurrente</option>
                                <option value="variable">Variable</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Monto por defecto</label>
                            <input type="number" step="0.01" wire:model="monto_default" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Plazo máximo de pago (días)</label>
                            <input type="number" wire:model="plazo_maximo_dias" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>

                        <div class="flex items-center gap-2 mt-6">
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
                            <th class="px-4 py-2">Color</th>
                            <th class="px-4 py-2">Nombre</th>
                            <th class="px-4 py-2">Tipo</th>
                            <th class="px-4 py-2">Monto default</th>
                            <th class="px-4 py-2">Plazo max.</th>
                            <th class="px-4 py-2">Activo</th>
                            @if (auth()->user()->canEdit())
                                <th class="px-4 py-2"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($conceptos as $concepto)
                            <tr>
                                <td class="px-4 py-2">
                                    <span class="inline-block w-6 h-6 rounded" style="background-color: {{ $concepto->color }}"></span>
                                </td>
                                <td class="px-4 py-2">{{ $concepto->nombre }}</td>
                                <td class="px-4 py-2 capitalize">{{ $concepto->tipo }}</td>
                                <td class="px-4 py-2">${{ number_format($concepto->monto_default ?? 0, 2) }}</td>
                                <td class="px-4 py-2">{{ $concepto->plazo_maximo_dias ?? '—' }}</td>
                                <td class="px-4 py-2">{{ $concepto->is_active ? 'Sí' : 'No' }}</td>
                                @if (auth()->user()->canEdit())
                                    <td class="px-4 py-2 text-right space-x-2">
                                        <button wire:click="edit({{ $concepto->id }})" class="text-indigo-600">Editar</button>
                                        <button wire:click="delete({{ $concepto->id }})" wire:confirm="¿Eliminar este rubro?" class="text-red-600">Eliminar</button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
