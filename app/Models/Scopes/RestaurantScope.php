<?php

namespace App\Models\Scopes;

use App\Exceptions\TenantNotSetException;
use App\Support\CurrentRestaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class RestaurantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $id = app(CurrentRestaurant::class)->id();

        if ($id === null) {
            throw TenantNotSetException::forModel($model::class);
        }

        $builder->where($model->qualifyColumn('restaurant_id'), $id);
    }
}
