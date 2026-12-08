<?php

namespace App\Support;

use App\Models\Restaurant;
use Closure;

/**
 * Holds the active tenant for the current request / job / test.
 * Registered as a singleton in AppServiceProvider.
 */
class CurrentRestaurant
{
    private ?Restaurant $restaurant = null;

    public function set(?Restaurant $restaurant): void
    {
        $this->restaurant = $restaurant;
    }

    public function forget(): void
    {
        $this->restaurant = null;
    }

    public function has(): bool
    {
        return $this->restaurant !== null;
    }

    public function get(): ?Restaurant
    {
        return $this->restaurant;
    }

    /** The active tenant's id, or null when none is set. Never throws. */
    public function id(): ?int
    {
        return $this->restaurant?->getKey();
    }

    /** Run $callback with $restaurant active, then restore the previous tenant. */
    public function run(Restaurant $restaurant, Closure $callback): mixed
    {
        $previous = $this->restaurant;
        $this->restaurant = $restaurant;

        try {
            return $callback($restaurant);
        } finally {
            $this->restaurant = $previous;
        }
    }
}
