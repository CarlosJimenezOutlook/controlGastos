<div>
    <div class="py-12">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="flex justify-between items-center flex-wrap gap-2">
                <a href="{{ route('periodos.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-gray-700">
                    &larr; Volver a periodos
                </a>

                @if (auth()->user()->canEdit())
                    <button wire:click="generarSiguiente" wire:confirm="¿Generar el siguiente periodo según la cadencia configurada?" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm">
                        + Generar siguiente periodo
                    </button>
                @endif
            </div>

            @if ($periodos->isEmpty())
                <p class="text-gray-500 text-sm">Aún no hay periodos generados.</p>
            @else
                <div class="bg-white shadow-sm rounded-lg overflow-x-auto" style="-webkit-overflow-scrolling: touch;">
                    <table class="text-sm border-collapse w-full">
                        <thead>
                            <tr>
                                <th class="sticky left-0 bg-gray-50 z-10 px-3 py-2 text-left w-40 sm:w-56">Concepto</th>
                                @foreach ($periodos as $periodo)
                                    <th class="px-3 py-2 text-center min-w-[8rem] bg-gray-50 font-medium">
                                        <a href="{{ route('periodos.show', $periodo) }}" wire:navigate class="hover:text-indigo-600">
                                            <div class="whitespace-nowrap">{{ $periodo->fecha_inicio->format('d/m') }} - {{ $periodo->fecha_fin->format('d/m/y') }}</div>
                                            <div class="text-[10px] text-gray-400 capitalize font-normal">{{ $periodo->tipo }}</div>
                                        </a>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody class="divide-y">
                            @foreach ($conceptos as $concepto)
                                <tr>
                                    <td class="sticky left-0 bg-white z-10 px-3 py-2 whitespace-nowrap">
                                        <span class="inline-block w-3 h-3 rounded-full mr-2 align-middle" style="background-color: {{ $concepto->color }}"></span>
                                        <span class="align-middle">{{ $concepto->nombre }}</span>
                                    </td>
                                    @foreach ($periodos as $periodo)
                                        @php($mov = $periodo->movimientosPorConcepto->get($concepto->id))
                                        <td class="px-3 py-2 text-center" @if($mov) style="background-color: {{ $concepto->color }}1A" @endif>
                                            @if ($mov)
                                                <a href="{{ route('periodos.show', $periodo) }}" wire:navigate class="hover:underline">
                                                    ${{ number_format($mov->monto_planeado, 0) }}
                                                </a>
                                            @else
                                                <span class="text-gray-300">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>

                        <tbody class="border-t-2 divide-y">
                            @foreach ($catalogoIngresos as $ingreso)
                                <tr>
                                    <td class="sticky left-0 bg-green-50 z-10 px-3 py-2 whitespace-nowrap">
                                        <span class="inline-block w-3 h-3 rounded-full mr-2 align-middle" style="background-color: {{ $ingreso->color }}"></span>
                                        {{ $ingreso->nombre }}
                                    </td>
                                    @foreach ($periodos as $periodo)
                                        @php($ip = $periodo->ingresosPorCatalogo->get($ingreso->id))
                                        <td class="px-3 py-2 text-center bg-green-50/40">
                                            @if ($ip)
                                                <a href="{{ route('periodos.show', $periodo) }}" wire:navigate class="hover:underline">
                                                    ${{ number_format($ip->monto_ingreso, 0) }}
                                                </a>
                                            @else
                                                <span class="text-gray-300">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>

                        <tfoot class="border-t-2 font-semibold bg-gray-50">
                            <tr>
                                <td class="sticky left-0 bg-gray-50 z-10 px-3 py-2">Total gastos</td>
                                @foreach ($periodos as $periodo)
                                    <td class="px-3 py-2 text-center">${{ number_format($periodo->totalPlaneado(), 0) }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <td class="sticky left-0 bg-gray-50 z-10 px-3 py-2">Total ingresos</td>
                                @foreach ($periodos as $periodo)
                                    <td class="px-3 py-2 text-center">${{ number_format($periodo->totalIngresos(), 0) }}</td>
                                @endforeach
                            </tr>
                            <tr class="text-xs text-gray-500">
                                <td class="sticky left-0 bg-gray-50 z-10 px-3 py-2">% recurrente / ingresos</td>
                                @foreach ($periodos as $periodo)
                                    <td class="px-3 py-2 text-center">{{ $periodo->porcentajeRecurrenteSobreIngresos() }}%</td>
                                @endforeach
                            </tr>
                            <tr class="text-xs text-gray-500">
                                <td class="sticky left-0 bg-gray-50 z-10 px-3 py-2">% variable / ingresos</td>
                                @foreach ($periodos as $periodo)
                                    <td class="px-3 py-2 text-center">{{ $periodo->porcentajeVariableSobreIngresos() }}%</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
