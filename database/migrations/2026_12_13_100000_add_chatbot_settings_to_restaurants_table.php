<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->boolean('chatbot_enabled')->default(false);
            $table->string('chatbot_label', 30)->default('Asisten');
            $table->unsignedInteger('chatbot_daily_quota')->default(300);
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['chatbot_enabled', 'chatbot_label', 'chatbot_daily_quota']);
        });
    }
};
