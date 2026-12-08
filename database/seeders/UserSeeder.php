<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Restaurant;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Development credentials only; change them before going live.
        User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@email.com',
            'password' => bcrypt('password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        // Keeps the previous admin login working, now as the Bakmi owner.
        User::create([
            'name' => 'Admin',
            'email' => 'admin@email.com',
            'password' => bcrypt('password'),
            'role' => User::ROLE_OWNER,
            'restaurant_id' => Restaurant::where('slug', RestaurantSeeder::BAKMI_SLUG)->firstOrFail()->id,
        ]);
    }
}
