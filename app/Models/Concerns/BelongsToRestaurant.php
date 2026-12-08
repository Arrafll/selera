<?php

namespace App\Models\Concerns;

use App\Exceptions\TenantNotSetException;
use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use App\Support\CurrentRestaurant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToRestaurant
{
    public static function bootBelongsToRestaurant(): void
    {
        static::addGlobalScope(new RestaurantScope);

        static::creating(function ($model) {
            $currentId = app(CurrentRestaurant::class)->id();

            // Explicit restaurant_id (e.g. seeding) is allowed only if it does
            // not contradict an active tenant.
            if ($model->restaurant_id !== null) {
                if ($currentId !== null && (int) $model->restaurant_id !== $currentId) {
                    $class = $model::class;

                    throw new \LogicException(
                        "Cannot create [{$class}] for restaurant {$model->restaurant_id} while restaurant {$currentId} is active."
                    );
                }

                return;
            }

            if ($currentId === null) {
                throw TenantNotSetException::forModel($model::class);
            }

            $model->restaurant_id = $currentId;
        });
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
