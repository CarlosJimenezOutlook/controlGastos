<div>
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (request()->query('checkout') === 'success')
                <div class="bg-green-50 text-green-700 text-sm rounded-md p-3">¡Suscripción activada correctamente!</div>
            @elseif (request()->query('checkout') === 'cancelled')
                <div class="bg-yellow-50 text-yellow-700 text-sm rounded-md p-3">Se canceló el proceso de pago.</div>
            @endif

            @error('paquete')
                <div class="bg-red-50 text-red-700 text-sm rounded-md p-3">{{ $message }}</div>
            @enderror

            <div class="bg-white shadow-sm rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500">Estado de tu cuenta</div>
                        <div class="text-lg font-semibold capitalize">{{ $tenant->status }}</div>
                        @if ($tenant->package)
                            <div class="text-sm text-gray-500">Paquete actual: {{ $tenant->package->name }} — ${{ number_format($tenant->package->price_monthly, 2) }}/mes</div>
                        @endif
                        @if ($tenant->status === 'trialing' && $tenant->trial_ends_at)
                            <div class="text-sm text-gray-500">Periodo de prueba hasta el {{ $tenant->trial_ends_at->format('d/m/Y') }}</div>
                        @endif
                    </div>

                    @if ($subscription)
                        <button wire:click="gestionar" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">
                            Gestionar suscripción
                        </button>
                    @endif
                </div>
            </div>

            @if (! $subscription)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($packages as $package)
                        <div class="bg-white shadow-sm rounded-lg p-6 flex flex-col">
                            <div class="font-semibold text-lg">{{ $package->name }}</div>
                            <div class="text-2xl font-bold mt-2">${{ number_format($package->price_monthly, 2) }}<span class="text-sm text-gray-500">/mes</span></div>
                            <div class="text-sm text-gray-500 mt-1">Hasta {{ $package->max_users }} usuarios</div>

                            <button wire:click="suscribir({{ $package->id }})" class="mt-4 px-4 py-2 bg-indigo-600 text-white rounded-md text-sm">
                                Suscribirse
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
