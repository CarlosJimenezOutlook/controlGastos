<?php

use Illuminate\Support\Facades\Route;

use App\Livewire\AcceptInvitation;
use App\Livewire\CatalogoIngresos;
use App\Livewire\ConfiguracionIA;
use App\Livewire\Conceptos;
use App\Livewire\Facturacion;
use App\Livewire\PeriodoShow;
use App\Livewire\Periodos;
use App\Livewire\PeriodosTimeline;
use App\Livewire\Usuarios;

Route::view('/', 'welcome');

Route::get('invitaciones/{token}', AcceptInvitation::class)->name('invitations.accept');

Route::middleware(['auth:web', 'verified', 'tenant'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('profile', 'profile')->name('profile');

    Route::get('conceptos', Conceptos::class)->name('conceptos.index');
    Route::get('catalogo-ingresos', CatalogoIngresos::class)->name('catalogo-ingresos.index');
    Route::get('periodos', Periodos::class)->name('periodos.index');
    Route::get('periodos/timeline', PeriodosTimeline::class)->name('periodos.timeline');
    Route::get('periodos/{periodo}', PeriodoShow::class)->name('periodos.show');
    Route::get('usuarios', Usuarios::class)->name('usuarios.index');
    Route::get('facturacion', Facturacion::class)->name('facturacion.index');
    Route::get('configuracion/ia', ConfiguracionIA::class)->name('configuracion-ia.index');
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
