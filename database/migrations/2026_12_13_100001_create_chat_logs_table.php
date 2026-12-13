<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * No customer name or phone number is stored here: a chat is tied to the
     * anonymous table session only.
     */
    public function up(): void
    {
        Schema::create('chat_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->index()->constrained()->cascadeOnDelete();
            $table->string('table_session_id', 64)->index();
            $table->text('question');
            $table->text('reply');
            $table->json('menu_ids');
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->string('status', 20); // ok | fallback | error | limited
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_logs');
    }
};
