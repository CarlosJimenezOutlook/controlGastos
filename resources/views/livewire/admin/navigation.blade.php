<nav x-data="{ open: false }" class="bg-gray-900 border-b border-gray-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center text-white font-semibold">
                    Panel de administración
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <a href="{{ route('admin.dashboard') }}" wire:navigate
                       class="inline-flex items-center px-1 pt-1 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'text-white border-b-2 border-indigo-400' : 'text-gray-300 hover:text-white' }}">
                        Tenants
                    </a>
                    <a href="{{ route('admin.packages') }}" wire:navigate
                       class="inline-flex items-center px-1 pt-1 text-sm font-medium {{ request()->routeIs('admin.packages') ? 'text-white border-b-2 border-indigo-400' : 'text-gray-300 hover:text-white' }}">
                        Paquetes
                    </a>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center">
                <button wire:click="logout" class="text-sm text-gray-300 hover:text-white">
                    Cerrar sesión
                </button>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-300 hover:text-white hover:bg-gray-800 focus:outline-none">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-300 hover:text-white">Tenants</a>
            <a href="{{ route('admin.packages') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-300 hover:text-white">Paquetes</a>
            <button wire:click="logout" class="block w-full text-start px-4 py-2 text-sm text-gray-300 hover:text-white">Cerrar sesión</button>
        </div>
    </div>
</nav>
