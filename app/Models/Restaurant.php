<?php

namespace App\Models;

use App\Support\Branding;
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
    ];

    /** Mirrors the column default, so a just-created model has it too. */
    protected $attributes = [
        'primary_color' => Branding::DEFAULT_COLOR,
    ];

    protected $casts = [
        'opening_hours' => 'array',
        'is_active' => 'boolean',
    ];

    /** Tenant-scoped: drop RestaurantScope explicitly outside a tenant context. */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
