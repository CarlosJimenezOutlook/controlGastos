<div>
    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-50 text-green-700 text-sm rounded-md p-3">{{ session('status') }}</div>
            @endif

            <div class="bg-blue-50 text-blue-700 text-sm rounded-md p-3">
                @if ($plataformaConfigurada)
                    Si no configuras tu propia clave, se usará la clave por defecto de la plataforma ({{ $proveedorPlataforma }}).
                @else
                    La plataforma todavía no tiene una clave de IA por defecto configurada. Para usar la función de sugerencias, agrega tu propia clave abajo.
                @endif
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6">
                <form wire:submit="guardar" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Proveedor</label>
                        <select wire:model="provider" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            <option value="anthropic">Anthropic (Claude)</option>
                            <option value="openai">OpenAI</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            API key
                            @if ($tieneClaveGuardada)
                                <span class="text-gray-400 font-normal">(ya configurada — déjalo en blanco para conservarla)</span>
                            @endif
                        </label>
                        <input type="password" wire:model="api_key" placeholder="{{ $tieneClaveGuardada ? '••••••••••••' : 'sk-...' }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        @error('api_key') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Modelo (opcional)</label>
                        <input type="text" wire:model="model" placeholder="Por defecto según el proveedor" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="is_active" id="is_active">
                        <label for="is_active" class="text-sm text-gray-700">Activa</label>
                    </div>

                    <div class="flex justify-end gap-2">
                        @if ($tieneClaveGuardada)
                            <button type="button" wire:click="eliminar" wire:confirm="¿Eliminar tu configuración de IA?" class="px-4 py-2 border border-red-300 text-red-600 rounded-md text-sm">
                                Eliminar
                            </button>
                        @endif
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm">
                            Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
