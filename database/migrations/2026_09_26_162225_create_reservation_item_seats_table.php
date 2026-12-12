<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_item_seats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('reservation_item_id')
                ->constrained('reservation_items')
                ->cascadeOnDelete();

            $table->foreignId('session_seat_id')
                ->constrained('session_seats')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['reservation_item_id', 'session_seat_id'],
                'reservation_item_seats_item_seat_unique'
            );

            $table->index(
                ['session_seat_id'],
                'reservation_item_seats_session_seat_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_item_seats');
    }
};