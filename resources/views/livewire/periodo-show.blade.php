<div>
    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Periodo') }} {{ $periodo->fecha_inicio->format('d/m/Y') }} - {{ $periodo->fecha_fin->format('d/m/Y') }}
                <span class="text-sm text-gray-500 capitalize">({{ $periodo->tipo }})</span>
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Tabla de gastos --}}
                <div class="lg:col-span-2 bg-white shadow-sm rounded-lg overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-2">Concepto</th>
                                <th class="px-4 py-2 text-right">Monto a pagar</th>
                                <th class="px-4 py-2 text-right">Abonado</th>
                                <th class="px-4 py-2 text-right">Pendiente</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($periodo->movimientos as $movimiento)
                                <tr>
                                    <td class="px-4 py-2">
                                        <span class="inline-block w-3 h-3 rounded-full mr-2" style="background-color: {{ $movimiento->concepto->color }}"></span>
                                        {{ $movimiento->concepto->nombre }}
                                    </td>
                                    <td class="px-4 py-2 text-right">
                                        <button wire:click="openDrillDown('movimiento', {{ $movimiento->id }})" class="underline hover:text-indigo-600">
                                            ${{ number_format($movimiento->monto_planeado, 2) }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-2 text-right">
                                        <button wire:click="openDrillDown('movimiento', {{ $movimiento->id }})" class="underline hover:text-indigo-600">
                                            ${{ number_format($movimiento->monto_abonado, 2) }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-2 text-right">${{ number_format($movimiento->pendiente, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td class="px-4 py-2">Total</td>
                                <td class="px-4 py-2 text-right">${{ number_format($periodo->totalPlaneado(), 2) }}</td>
                                <td class="px-4 py-2 text-right">${{ number_format($periodo->totalAbonado(), 2) }}</td>
                                <td class="px-4 py-2 text-right">${{ number_format($periodo->totalPendiente(), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>

                    @if (auth()->user()->canEdit() && $conceptosDisponibles->isNotEmpty())
                        <div class="p-4 border-t flex gap-2 items-center">
                            <select wire:model="conceptoVariableSeleccionado" class="rounded-md border-gray-300 text-sm flex-1">
                                <option value="">Agregar gasto variable...</option>
                                @foreach ($conceptosDisponibles as $concepto)
                                    <option value="{{ $concepto->id }}">{{ $concepto->nombre }}</option>
                                @endforeach
                            </select>
                            <button wire:click="agregarConceptoVariable" class="px-3 py-2 bg-gray-800 text-white rounded-md text-sm">Agregar</button>
                        </div>
                    @endif
                </div>

                {{-- Tabla de ingresos --}}
                <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-2">Ingreso</th>
                                <th class="px-4 py-2 text-right">Monto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($periodo->ingresos as $ingresoPeriodo)
                                <tr>
                                    <td class="px-4 py-2">
                                        <span class="inline-block w-3 h-3 rounded-full mr-2" style="background-color: {{ $ingresoPeriodo->catalogoIngreso->color }}"></span>
                                        {{ $ingresoPeriodo->catalogoIngreso->nombre }}
                                    </td>
                                    <td class="px-4 py-2 text-right">
                                        <button wire:click="openDrillDown('ingreso', {{ $ingresoPeriodo->id }})" class="underline hover:text-indigo-600">
                                            ${{ number_format($ingresoPeriodo->monto_ingreso, 2) }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td class="px-4 py-2">Total</td>
                                <td class="px-4 py-2 text-right">${{ number_format($periodo->totalIngresos(), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>

                    @if (auth()->user()->canEdit() && $ingresosDisponibles->isNotEmpty())
                        <div class="p-4 border-t flex gap-2 items-center">
                            <select wire:model="catalogoIngresoVariableSeleccionado" class="rounded-md border-gray-300 text-sm flex-1">
                                <option value="">Agregar ingreso variable...</option>
                                @foreach ($ingresosDisponibles as $ingreso)
                                    <option value="{{ $ingreso->id }}">{{ $ingreso->nombre }}</option>
                                @endforeach
                            </select>
                            <button wire:click="agregarIngresoVariable" class="px-3 py-2 bg-gray-800 text-white rounded-md text-sm">Agregar</button>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Resumen / footer de porcentajes --}}
            <div class="bg-white shadow-sm rounded-lg p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div>
                    <div class="text-gray-500">Total ingresos</div>
                    <div class="text-lg font-semibold">${{ number_format($periodo->totalIngresos(), 2) }}</div>
                </div>
                <div>
                    <div class="text-gray-500">Gastos recurrentes</div>
                    <div class="text-lg font-semibold">${{ number_format($periodo->totalRecurrente(), 2) }}</div>
                    <div class="text-gray-500">{{ $periodo->porcentajeRecurrenteSobreIngresos() }}% de los ingresos</div>
                </div>
                <div>
                    <div class="text-gray-500">Gastos variables</div>
                    <div class="text-lg font-semibold">${{ number_format($periodo->totalVariable(), 2) }}</div>
                    <div class="text-gray-500">{{ $periodo->porcentajeVariableSobreIngresos() }}% de los ingresos</div>
                </div>
                <div>
                    <div class="text-gray-500">Libre</div>
                    <div class="text-lg font-semibold">${{ number_format($periodo->totalIngresos() - $periodo->totalPlaneado(), 2) }}</div>
                </div>
            </div>

            {{-- Sugerencias de IA --}}
            <div class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800">Sugerencias de distribución (IA)</h3>
                    @if (auth()->user()->canEdit())
                        <button wire:click="generarEscenario" wire:loading.attr="disabled" class="px-3 py-2 bg-indigo-600 text-white rounded-md text-sm disabled:opacity-50">
                            <span wire:loading.remove wire:target="generarEscenario">Generar sugerencia</span>
                            <span wire:loading wire:target="generarEscenario">Generando...</span>
                        </button>
                    @endif
                </div>

                @error('escenario')
                    <div class="bg-red-50 text-red-700 text-sm rounded-md p-3">{{ $message }}</div>
                @enderror

                @if ($escenarios->isEmpty())
                    <p class="text-sm text-gray-500">Aún no se ha generado ninguna sugerencia para este periodo.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($escenarios as $escenario)
                            <div class="border rounded-md p-4">
                                <div class="flex items-center justify-between">
                                    <div class="text-sm text-gray-500">
                                        {{ $escenario->generated_at?->format('d/m/Y H:i') }} por {{ $escenario->creadoPor->name }}
                                        <span class="ml-2 px-2 py-0.5 rounded text-xs
                                            {{ match($escenario->status) {
                                                'applied' => 'bg-green-100 text-green-700',
                                                'discarded' => 'bg-gray-100 text-gray-500',
                                                default => 'bg-yellow-100 text-yellow-700',
                                            } }}">
                                            {{ $escenario->status }}
                                        </span>
                                    </div>
                                    @if ($escenario->status === 'draft' && auth()->user()->canEdit())
                                        <div class="space-x-2">
                                            <button wire:click="aplicarEscenario({{ $escenario->id }})" wire:confirm="¿Aplicar esta sugerencia como abonos reales?" class="text-sm text-indigo-600">Aplicar</button>
                                            <button wire:click="descartarEscenario({{ $escenario->id }})" class="text-sm text-red-600">Descartar</button>
                                        </div>
                                    @endif
                                </div>

                                <table class="w-full text-sm text-left mt-3">
                                    <thead class="text-gray-500 text-xs uppercase">
                                        <tr>
                                            <th class="py-1">Concepto</th>
                                            <th class="py-1 text-right">Monto sugerido</th>
                                            <th class="py-1">Justificación</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        @foreach ($escenario->payload as $item)
                                            <tr>
                                                <td class="py-1">
                                                    {{ optional($periodo->movimientos->firstWhere('id', $item['movimiento_id'] ?? null))->concepto->nombre ?? '—' }}
                                                </td>
                                                <td class="py-1 text-right">${{ number_format($item['monto_sugerido'] ?? 0, 2) }}</td>
                                                <td class="py-1 text-gray-500">{{ $item['justificacion'] ?? '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal drill-down --}}
    @if ($drillType)
        <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50" wire:click.self="closeDrillDown">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-lg p-6 space-y-4">
                <div class="flex justify-between items-center">
                    <h3 class="font-semibold text-lg">Detalle</h3>
                    <button wire:click="closeDrillDown" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>

                <table class="w-full text-sm text-left">
                    <thead class="text-gray-500 uppercase text-xs">
                        <tr>
                            <th class="py-1">Fecha</th>
                            <th class="py-1 text-right">Monto</th>
                            @if ($drillType === 'movimiento')
                                <th class="py-1 text-right">Abonado</th>
                            @endif
                            <th class="py-1">Nota</th>
                            @if (auth()->user()->canEdit())
                                <th class="py-1"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($this->drillDetalles as $detalle)
                            <tr>
                                <td class="py-1">{{ $detalle->fecha->format('d/m/Y') }}</td>
                                <td class="py-1 text-right">${{ number_format($detalle->monto, 2) }}</td>
                                @if ($drillType === 'movimiento')
                                    <td class="py-1 text-right">${{ number_format($detalle->abonado, 2) }}</td>
                                @endif
                                <td class="py-1">{{ $detalle->nota }}</td>
                                @if (auth()->user()->canEdit())
                                    <td class="py-1 text-right">
                                        <button wire:click="deleteDetalle({{ $detalle->id }})" wire:confirm="¿Eliminar este detalle?" class="text-red-600">Eliminar</button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if (auth()->user()->canEdit())
                    <form wire:submit="addDetalle" class="grid grid-cols-2 gap-2 border-t pt-4">
                        <div>
                            <label class="block text-xs text-gray-500">Monto</label>
                            <input type="number" step="0.01" wire:model="nuevoMonto" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            @error('nuevoMonto') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        @if ($drillType === 'movimiento')
                            <div>
                                <label class="block text-xs text-gray-500">Abonado</label>
                                <input type="number" step="0.01" wire:model="nuevoAbonado" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs text-gray-500">Fecha</label>
                            <input type="date" wire:model="nuevaFecha" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Nota</label>
                            <input type="text" wire:model="nuevaNota" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div class="col-span-2 flex justify-end">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm">Agregar detalle</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
