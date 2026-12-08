<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use BelongsToRestaurant;

    protected $fillable = [
        'name',
        'description',
        'price',
        'image_path',
        'category',
        'is_available',
    ];

    public function categoryModel()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function reviews()
    {
        return $this->hasMany(MenuReview::class);
    }
}
