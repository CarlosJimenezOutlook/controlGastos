<div>
    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @error('usuarios')
                <div class="bg-red-50 text-red-700 text-sm rounded-md p-3">{{ $message }}</div>
            @enderror

            <div class="flex justify-end">
                <button wire:click="$toggle('showInviteForm')" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">
                    + Invitar usuario
                </button>
            </div>

            @if ($showInviteForm)
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <form wire:submit="invitar" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Correo</label>
                            <input type="email" wire:model="email" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('email') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Rol</label>
                            <select wire:model="role" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="admin">Administrador</option>
                                <option value="editor">Editor</option>
                                <option value="viewer">Solo lectura</option>
                            </select>
                        </div>

                        <div class="sm:col-span-3 flex justify-end">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm">Enviar invitación</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                        <tr>
                            <th class="px-4 py-2">Nombre</th>
                            <th class="px-4 py-2">Correo</th>
                            <th class="px-4 py-2">Rol</th>
                            <th class="px-4 py-2">Estado</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($usuarios as $usuario)
                            <tr>
                                <td class="px-4 py-2">{{ $usuario->name }} @if($usuario->id === auth()->id()) <span class="text-xs text-gray-400">(tú)</span> @endif</td>
                                <td class="px-4 py-2">{{ $usuario->email }}</td>
                                <td class="px-4 py-2">
                                    <select wire:change="cambiarRol({{ $usuario->id }}, $event.target.value)" class="rounded-md border-gray-300 text-sm">
                                        <option value="admin" @selected($usuario->role === 'admin')>Administrador</option>
                                        <option value="editor" @selected($usuario->role === 'editor')>Editor</option>
                                        <option value="viewer" @selected($usuario->role === 'viewer')>Solo lectura</option>
                                    </select>
                                </td>
                                <td class="px-4 py-2">
                                    <span class="px-2 py-1 rounded text-xs {{ $usuario->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $usuario->is_active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-right">
                                    @if ($usuario->id !== auth()->id())
                                        <button wire:click="alternarActivo({{ $usuario->id }})" class="text-sm text-gray-600 hover:text-gray-900">
                                            {{ $usuario->is_active ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($invitaciones->isNotEmpty())
                <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                    <div class="px-4 py-2 bg-gray-50 text-gray-500 uppercase text-xs font-medium">Invitaciones pendientes</div>
                    <table class="w-full text-sm text-left">
                        <tbody class="divide-y">
                            @foreach ($invitaciones as $invitacion)
                                <tr>
                                    <td class="px-4 py-2">{{ $invitacion->email }}</td>
                                    <td class="px-4 py-2 capitalize">{{ $invitacion->role }}</td>
                                    <td class="px-4 py-2 text-gray-400">Expira {{ $invitacion->expires_at->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2 text-right space-x-2">
                                        <button wire:click="reenviar({{ $invitacion->id }})" class="text-indigo-600">Reenviar</button>
                                        <button wire:click="cancelarInvitacion({{ $invitacion->id }})" wire:confirm="¿Cancelar esta invitación?" class="text-red-600">Cancelar</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
