<?php

namespace App\Exceptions;

use LogicException;

/**
 * Thrown when a tenant-owned model is queried or created while no restaurant
 * is active. Failing loudly beats silently returning every restaurant's data.
 */
class TenantNotSetException extends LogicException
{
    public static function forModel(string $model): self
    {
        return new self(
            "No active restaurant (tenant) while accessing [{$model}]. "
            . 'Set one via CurrentRestaurant, or call withoutGlobalScope(RestaurantScope::class) explicitly.'
        );
    }
}
