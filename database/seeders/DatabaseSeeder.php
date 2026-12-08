<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Restaurant;
use App\Support\CurrentRestaurant;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RestaurantSeeder::class);

        $bakmi = Restaurant::where('slug', RestaurantSeeder::BAKMI_SLUG)->firstOrFail();

        app(CurrentRestaurant::class)->run($bakmi, function () {
            $this->call(CategorySeeder::class);
            $this->call(MenuSeeder::class);
            $this->call(AssessmentCriteriaSeeder::class);
        });

        $this->call(UserSeeder::class);
        $this->call(SecondRestaurantSeeder::class);
    }
}
