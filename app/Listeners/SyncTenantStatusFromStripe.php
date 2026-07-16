<?php

namespace App\Listeners;

use App\Models\Tenant;
use Laravel\Cashier\Events\WebhookHandled;

class SyncTenantStatusFromStripe
{
    /**
     * Cashier already syncs its own `subscriptions` table when handling the
     * webhook; this listener additionally mirrors that into tenants.status,
     * which is what the rest of the app reads to decide whether a tenant can
     * use the product (so we never call Stripe on every request).
     */
    public function handle(WebhookHandled $event): void
    {
        $customerId = $event->payload['data']['object']['customer'] ?? null;

        if (! $customerId) {
            return;
        }

        $tenant = Tenant::where('stripe_id', $customerId)->first();

        if (! $tenant) {
            return;
        }

        $subscription = $tenant->subscription();

        if (! $subscription) {
            return;
        }

        $tenant->update(['status' => $this->mapStripeStatus($subscription->stripe_status)]);
    }

    protected function mapStripeStatus(string $stripeStatus): string
    {
        return match ($stripeStatus) {
            'trialing' => 'trialing',
            'active' => 'active',
            'past_due', 'incomplete', 'unpaid' => 'past_due',
            'canceled', 'incomplete_expired' => 'canceled',
            default => 'past_due',
        };
    }
}
