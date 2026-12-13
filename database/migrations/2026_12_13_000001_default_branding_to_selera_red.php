<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The default brand colour moves from amber-700 to Selera red. Restaurants
 * still on the old default never chose a colour, so they move along with it.
 * Bakmi Jawa Mas Agus is the exception: amber is its own colour.
 */
return new class extends Migration
{
    private const OLD = '#b45309';

    private const NEW = '#bd0100';

    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('primary_color', 7)->default(self::NEW)->change();
        });

        DB::table('restaurants')
            ->where('slug', '!=', 'bakmi-jawa-mas-agus')
            ->whereRaw('lower(primary_color) = ?', [self::OLD])
            ->update(['primary_color' => self::NEW]);
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('primary_color', 7)->default(self::OLD)->change();
        });

        DB::table('restaurants')->where('primary_color', self::NEW)->update(['primary_color' => self::OLD]);
    }
};
