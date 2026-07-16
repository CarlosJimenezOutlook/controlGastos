<?php

namespace App\Providers;

use App\Listeners\SyncTenantStatusFromStripe;
use App\Models\IngresoDetalle;
use App\Models\MovimientoDetalle;
use App\Observers\IngresoDetalleObserver;
use App\Observers\MovimientoDetalleObserver;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Events\WebhookHandled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CurrentTenant::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // WAMP's bundled MySQL 8.0 uses an InnoDB row format that caps index
        // key length at 1000 bytes; utf8mb4 varchar(255) unique indexes exceed that.
        Schema::defaultStringLength(191);

        MovimientoDetalle::observe(MovimientoDetalleObserver::class);
        IngresoDetalle::observe(IngresoDetalleObserver::class);

        Event::listen(WebhookHandled::class, SyncTenantStatusFromStripe::class);
    }
}
