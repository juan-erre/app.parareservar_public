<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_seats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('activity_session_id')
                ->constrained('activity_sessions')
                ->cascadeOnDelete();

            $table->foreignId('seat_id')
                ->constrained('seats')
                ->restrictOnDelete();

            $table->string('status', 20)
                ->default('available');

            $table->foreignId('session_ticket_type_id')
                ->nullable()
                ->constrained('session_ticket_types')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['activity_session_id', 'seat_id'],
                'session_seats_session_id_seat_id_unique'
            );

            $table->index(
                ['activity_session_id', 'status'],
                'session_seats_session_id_status_index'
            );

            $table->index(
                ['session_ticket_type_id', 'status'],
                'session_seats_ticket_type_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_seats');
    }
};
