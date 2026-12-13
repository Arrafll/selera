<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToRestaurant, HasVersion4Uuids;

    /** The primary key stays an auto-increment integer; only public_id is a UUID. */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected $fillable = [
        'table_id',
        'table_session_id',
        'customer_name',
        'customer_phone',
        'notes',
        'voucher_code',
        'discount_amount',
        'total_price',
        'status',
    ];

    public const STATUS_CANCELLED = 'dibatalkan';

    public function scopeNotCancelled(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_CANCELLED);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(MenuReview::class);
    }

    public function table()
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }
}
