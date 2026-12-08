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

    /** An active restaurant without orders for this many days needs attention. */
    public const IDLE_DAYS = 7;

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
    ];

    /** Mirrors the column default, so a just-created model has it too. */
    protected $attributes = [
        'primary_color' => Branding::DEFAULT_COLOR,
    ];

    protected $casts = [
        'opening_hours' => 'array',
        'is_active' => 'boolean',
        // Filled by scopeWithActivity().
        'last_order_at' => 'datetime',
    ];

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

    /** Active restaurants with no menu, no table, or no recent order. */
    public function scopeNeedingAttention(Builder $query): Builder
    {
        $unscoped = fn ($relation) => $relation->withoutGlobalScope(RestaurantScope::class);

        return $query->where('is_active', true)->where(fn ($q) => $q
            ->whereDoesntHave('menus', $unscoped)
            ->orWhereDoesntHave('tables', $unscoped)
            ->orWhereDoesntHave('orders', fn ($orders) => self::recentOrders($orders)));
    }

    /** Active restaurants without an order in the last IDLE_DAYS days. */
    public function scopeIdle(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereDoesntHave('orders', fn ($orders) => self::recentOrders($orders));
    }

    private static function recentOrders(Builder $orders): Builder
    {
        return $orders->withoutGlobalScope(RestaurantScope::class)
            ->where('created_at', '>=', now()->subDays(self::IDLE_DAYS));
    }

    /**
     * Why an active restaurant needs attention. Needs scopeWithActivity().
     *
     * @return list<string>
     */
    public function attentionReasons(): array
    {
        if (! $this->is_active) {
            return [];
        }

        $idleSince = now()->subDays(self::IDLE_DAYS);

        return array_values(array_filter([
            $this->menus_count === 0 ? 'Belum ada menu' : null,
            $this->tables_count === 0 ? 'Belum ada meja' : null,
            ! $this->last_order_at || $this->last_order_at->lt($idleSince)
                ? 'Tanpa order ' . self::IDLE_DAYS . ' hari'
                : null,
        ]));
    }

    public function publicUrl(): string
    {
        return route('restaurant.show', $this->slug);
    }
}
