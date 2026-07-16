<div>
    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (auth()->user()->canEdit())
                <div class="flex justify-end gap-2">
                    <a href="{{ route('periodos.timeline') }}" wire:navigate class="px-4 py-2 border rounded-md text-sm">
                        Ver línea de tiempo
                    </a>
                    <button wire:click="generarSiguiente" wire:confirm="¿Generar el siguiente periodo según la cadencia configurada?" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm">
                        Generar siguiente periodo
                    </button>
                    <button wire:click="create" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">
                        + Periodo personalizado
                    </button>
                </div>
            @endif

            @if ($showForm)
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Tipo</label>
                            <select wire:model="tipo" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="semanal">Semanal</option>
                                <option value="quincenal">Quincenal</option>
                                <option value="mensual">Mensual</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fecha inicio</label>
                            <input type="date" wire:model="fecha_inicio" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('fecha_inicio') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fecha fin</label>
                            <input type="date" wire:model="fecha_fin" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('fecha_fin') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div class="sm:col-span-3 flex gap-2 justify-end">
                            <button type="button" wire:click="cancel" class="px-4 py-2 border rounded-md text-sm">Cancelar</button>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm">Generar periodo</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                        <tr>
                            <th class="px-4 py-2">Periodo</th>
                            <th class="px-4 py-2">Tipo</th>
                            <th class="px-4 py-2">Total planeado</th>
                            <th class="px-4 py-2">Total ingresos</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($periodos as $periodo)
                            <tr>
                                <td class="px-4 py-2">{{ $periodo->fecha_inicio->format('d/m/Y') }} - {{ $periodo->fecha_fin->format('d/m/Y') }}</td>
                                <td class="px-4 py-2 capitalize">{{ $periodo->tipo }}</td>
                                <td class="px-4 py-2">${{ number_format($periodo->total_planeado ?? 0, 2) }}</td>
                                <td class="px-4 py-2">${{ number_format($periodo->total_ingresos ?? 0, 2) }}</td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('periodos.show', $periodo) }}" class="text-indigo-600">Ver detalle</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
