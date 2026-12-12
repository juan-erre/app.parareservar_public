<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('guest_name', 255)->nullable();
            $table->string('guest_email')->nullable();
            $table->string('guest_phone', 30)->nullable();

            $table->string('checkout_token_hash', 64)
                ->nullable()
                ->unique();

            $table->foreignId('activity_id')
                ->constrained('activities')
                ->restrictOnDelete();

            $table->foreignId('activity_session_id')
                ->constrained('activity_sessions')
                ->restrictOnDelete();

            $table->string('status', 20)
                ->default('pending');

            $table->timestamp('expires_at');

            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('fees', 10, 2)->default(0);
            $table->decimal('fee_tax', 10, 2)->default(0);
            $table->decimal('donation', 10, 2)->default(0);

            $table->decimal('platform_commission', 10, 2)
                ->default(0);

            $table->decimal('total', 10, 2)->default(0);

            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('expired_at')->nullable();

            $table->timestamp('confirmation_sent_at')
                ->nullable();

            $table->timestamps();

            $table->index(
                ['entity_id', 'status'],
                'reservations_entity_id_status_index',
            );

            $table->index(
                ['user_id', 'status'],
                'reservations_user_id_status_index',
            );

            $table->index(
                ['activity_id', 'status'],
                'reservations_activity_id_status_index',
            );

            $table->index(
                ['activity_session_id', 'status'],
                'reservations_session_id_status_index',
            );

            $table->index(
                ['status', 'expires_at'],
                'reservations_status_expires_at_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};