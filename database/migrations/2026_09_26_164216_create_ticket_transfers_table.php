<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_transfers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ticket_id')
                ->constrained('tickets')
                ->restrictOnDelete();

            $table->foreignId('from_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('to_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 20)
                ->default('pending')
                ->index();

            $table->string('token', 255)
                ->nullable()
                ->unique();

            $table->timestamp('expires_at')
                ->nullable();

            $table->timestamp('accepted_at')
                ->nullable();

            $table->timestamps();

            $table->index(
                ['ticket_id', 'status'],
                'ticket_transfers_ticket_id_status_index'
            );

            $table->index(
                ['from_user_id', 'status'],
                'ticket_transfers_from_user_status_index'
            );

            $table->index(
                ['to_user_id', 'status'],
                'ticket_transfers_to_user_status_index'
            );

            $table->index(
                ['status', 'expires_at'],
                'ticket_transfers_status_expires_at_index'
            );

            $table->string('to_email')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_transfers');
    }
};