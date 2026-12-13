<?php

namespace App\Models;

use App\Models\Scopes\RestaurantScope;
use App\Support\Branding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The tenant itself. Deliberately NOT scoped by RestaurantScope.
 */
class Restaurant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'description',
        'address',
        'phone',
        'opening_hours',
        'logo_path',
        'favicon_path',
        'primary_color',
        'meta_title',
        'hero_image_path',
        'is_active',
        'chatbot_enabled',
        'chatbot_label',
        'chatbot_daily_quota',
    ];

    /** Mirrors the column default, so a just-created model has it too. */
    protected $attributes = [
        'primary_color' => Branding::DEFAULT_COLOR,
        'chatbot_enabled' => false,
        'chatbot_label' => 'Asisten',
        'chatbot_daily_quota' => 300,
    ];

    protected $casts = [
        'opening_hours' => 'array',
        'is_active' => 'boolean',
        'chatbot_enabled' => 'boolean',
        'chatbot_daily_quota' => 'integer',
        'deactivated_at' => 'datetime',
        // Filled by scopeWithActivity() and RestaurantSetup::apply().
        'last_order_at' => 'datetime',
        'first_order_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Every way of switching a restaurant off or on goes through here.
        static::saving(function (self $restaurant) {
            if ($restaurant->isDirty('is_active')) {
                $restaurant->deactivated_at = $restaurant->is_active ? null : now();
            }
        });
    }

    /** Tenant-scoped: drop RestaurantScope explicitly outside a tenant context. */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** Tenant-scoped: drop RestaurantScope explicitly outside a tenant context. */
    public function menus()
    {
        return $this->hasMany(Menu::class);
    }

    /** Tenant-scoped: drop RestaurantScope explicitly outside a tenant context. */
    public function tables()
    {
        return $this->hasMany(RestaurantTable::class);
    }

    /** Not tenant-scoped. Normally exactly one. */
    public function owners()
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_OWNER);
    }

    /**
     * Adds menus_count, tables_count and last_order_at across tenants.
     * Only counts and a timestamp: no order (customer) data leaves the query.
     */
    public function scopeWithActivity(Builder $query): Builder
    {
        $unscoped = fn ($relation) => $relation->withoutGlobalScope(RestaurantScope::class);

        return $query
            ->withCount(['menus' => $unscoped, 'tables' => $unscoped])
            ->withMax(['orders as last_order_at' => $unscoped], 'created_at');
    }

    public function publicUrl(): string
    {
        return route('restaurant.show', $this->slug);
    }
}
