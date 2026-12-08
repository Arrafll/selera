<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use BelongsToRestaurant;

    protected $fillable = ['name'];
    public function menus()
    {
        return $this->hasMany(Menu::class, 'category', 'name');
    }
}
