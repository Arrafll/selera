<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| All channels here are private: order events carry customer data.
|
*/

// New-order notifications: only the owner of that restaurant may listen.
Broadcast::channel(
    'restaurant.{restaurantId}.orders',
    fn (User $user, string $restaurantId) => $user->isOwner() && $user->restaurant_id === (int) $restaurantId,
    ['guards' => ['web']]
);
