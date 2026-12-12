<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->foreignId('order_item_id')
                ->constrained('order_items')
                ->restrictOnDelete();

            $table->foreignId('activity_id')
                ->constrained('activities')
                ->restrictOnDelete();

            $table->foreignId('activity_session_id')
                ->constrained('activity_sessions')
                ->restrictOnDelete();

            $table->foreignId('session_ticket_type_id')
                ->constrained('session_ticket_types')
                ->restrictOnDelete();

            $table->foreignId('session_seat_id')
                ->nullable()
                ->constrained('session_seats')
                ->restrictOnDelete();

            $table->uuid('uuid')
                ->unique();

            $table->string('code', 100)
                ->unique();

            $table->string('validation_token', 255)
                ->unique();

            $table->string('status', 20)
                ->default('issued')
                ->index();

            $table->string('holder_name', 255)
                ->nullable();

            $table->string('holder_email')
                ->nullable();

            $table->string('holder_phone', 30)
                ->nullable();

            $table->timestamp('issued_at')
                ->nullable();

            $table->timestamp('used_at')
                ->nullable();

            $table->timestamp('cancelled_at')
                ->nullable();

            $table->timestamp('refunded_at')
                ->nullable();

            $table->timestamps();

            $table->index(
                ['entity_id', 'status'],
                'tickets_entity_id_status_index'
            );

            $table->index(
                ['user_id', 'status'],
                'tickets_user_id_status_index'
            );

            $table->index(
                ['order_id', 'status'],
                'tickets_order_id_status_index'
            );

            $table->index(
                ['activity_session_id', 'status'],
                'tickets_session_id_status_index'
            );

            $table->index(
                ['session_ticket_type_id', 'status'],
                'tickets_ticket_type_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};