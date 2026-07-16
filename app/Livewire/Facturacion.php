<?php

namespace App\Livewire;

use App\Models\Package;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['header' => 'Facturación'])]
class Facturacion extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }

    public function render()
    {
        $tenant = auth()->user()->tenant;

        return view('livewire.facturacion', [
            'tenant' => $tenant,
            'subscription' => $tenant->subscription(),
            'packages' => Package::query()->where('is_active', true)->orderBy('orden')->get(),
        ]);
    }

    public function suscribir(int $packageId)
    {
        $tenant = auth()->user()->tenant;
        $package = Package::findOrFail($packageId);

        if (! $package->stripe_price_id) {
            $this->addError('paquete', 'Este paquete todavía no tiene un precio configurado en Stripe. Contacta a soporte.');

            return;
        }

        $checkout = $tenant->newSubscription('default', $package->stripe_price_id)
            ->checkout([
                'success_url' => route('facturacion.index').'?checkout=success',
                'cancel_url' => route('facturacion.index').'?checkout=cancelled',
            ]);

        return $this->redirect($checkout->asStripeCheckoutSession()->url);
    }

    public function gestionar()
    {
        $tenant = auth()->user()->tenant;

        return $this->redirect($tenant->billingPortalUrl(route('facturacion.index')));
    }
}
