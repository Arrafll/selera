<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    use BelongsToRestaurant;

    protected $fillable = ['session_id', 'menu_id', 'quantity'];

    protected $casts = ['quantity' => 'integer'];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
