<?php

namespace App\Models\Concerns;

trait HasPortalAccess
{
    public function requiresTwoFactor(): bool
    {
        foreach (config('nexora.portals') as $portal => $settings) {
            if ($settings['two_factor_required'] && $this->canEnterPortal($portal)) {
                return true;
            }
        }

        return false;
    }

    public function canEnterPortal(string $portal): bool
    {
        $settings = config("nexora.portals.$portal");
        if (! $settings || $this->status !== 'active' || $this->trashed()) {
            return false;
        }

        $provider = config('auth.guards.'.$settings['guard'].'.provider');
        $model = config("auth.providers.$provider.model");
        if (! $this instanceof $model) {
            return false;
        }

        if (! $this->hasAbility($settings['ability'])) {
            return false;
        }

        return match ($portal) {
            'fulfillment' => $this->mall?->status === 'active',
            'admin' => $this->super_admin || $this->mall?->status === 'active',
            'vendor' => $this->store?->status === 'active' && $this->store->mall?->status === 'active',
            default => true,
        };
    }
}
