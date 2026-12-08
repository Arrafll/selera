<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Restaurant;
use App\Support\CurrentRestaurant;
use Illuminate\Database\Seeder;

/** Small dummy restaurant for checking tenant isolation. */
class SecondRestaurantSeeder extends Seeder
{
    public function run(): void
    {
        $restaurant = Restaurant::create([
            'name' => 'Warung Uji Isolasi',
            'slug' => 'warung-uji-isolasi',
            'primary_color' => '#1d4ed8', // visibly different from the first
        ]);

        app(CurrentRestaurant::class)->run($restaurant, function () {
            // Same name as a Bakmi category: unique per restaurant, not globally.
            Category::create(['name' => 'Minuman']);

            Menu::create(['name' => 'Es Uji Coba', 'price' => 1000, 'category' => 'Minuman']);
        });
    }
}
