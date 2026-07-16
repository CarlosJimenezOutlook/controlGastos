<div>
    @if ($invalida)
        <div class="text-center space-y-2">
            <h1 class="text-lg font-semibold text-gray-800">Invitación no válida</h1>
            <p class="text-sm text-gray-500">Este enlace ya expiró, ya fue usado, o no existe.</p>
            <a href="{{ route('login') }}" wire:navigate class="text-indigo-600 text-sm underline">Ir a iniciar sesión</a>
        </div>
    @else
        <h1 class="text-lg font-semibold text-gray-800 mb-1">Únete a {{ $invitation->tenant->name }}</h1>
        <p class="text-sm text-gray-500 mb-4">
            Te invitaron como <strong class="capitalize">{{ $invitation->role }}</strong>. Completa tus datos para crear tu cuenta.
        </p>

        <form wire:submit="aceptar">
            <div>
                <x-input-label for="email" value="Correo" />
                <x-text-input id="email" class="block mt-1 w-full bg-gray-100" type="email" :value="$invitation->email" disabled />
            </div>

            <div class="mt-4">
                <x-input-label for="name" value="Nombre" />
                <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div class="mt-4">
                <x-input-label for="password" value="Contraseña" />
                <x-text-input wire:model="password" id="password" class="block mt-1 w-full" type="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="mt-4">
                <x-input-label for="password_confirmation" value="Confirmar contraseña" />
                <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full" type="password" required autocomplete="new-password" />
            </div>

            <div class="flex items-center justify-end mt-4">
                <x-primary-button>
                    Crear cuenta
                </x-primary-button>
            </div>
        </form>
    @endif
</div>
