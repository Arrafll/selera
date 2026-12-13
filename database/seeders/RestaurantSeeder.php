<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use Illuminate\Database\Seeder;

class RestaurantSeeder extends Seeder
{
    public const BAKMI_SLUG = 'bakmi-jawa-mas-agus';

    public function run(): void
    {
        Restaurant::create([
            'name' => 'Bakmi Jawa Mas Agus',
            'slug' => self::BAKMI_SLUG,
            'tagline' => 'Masakan Tulus, Rasane Nyess Tenan',
            'description' => 'Bakmi Jawa Mas Agus adalah rumah makan keluarga yang menyajikan bakmi tradisional dengan resep turun-temurun. Kami menggunakan bahan segar dan teknik memasak yang menjaga cita rasa otentik.',
            'address' => 'Jl. Raya Jakarta-Bogor No.4, Sukamaju Baru, Kec. Tapos, Kota Depok, Jawa Barat 16416',
            'phone' => '0813-1772-5228',
            'opening_hours' => [
                'Senin-Jumat' => '09:00 - 21:00',
                'Sabtu-Minggu' => '09:00 - 22:00',
            ],
            'logo_path' => 'images/logo.jpeg',
            'favicon_path' => 'images/logo.ico',
            'hero_image_path' => 'images/hero.jpg',
            'primary_color' => '#b45309', // its own amber, not the platform's red
        ]);
    }
}
