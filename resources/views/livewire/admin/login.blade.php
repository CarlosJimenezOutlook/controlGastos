<div>
    <h1 class="text-lg font-semibold text-gray-800 mb-4">Panel de administración</h1>

    <form wire:submit="login">
        <div>
            <x-input-label for="email" value="Correo" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Contraseña" />
            <x-text-input wire:model="password" id="password" class="block mt-1 w-full" type="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Entrar
            </x-primary-button>
        </div>
    </form>
</div>
