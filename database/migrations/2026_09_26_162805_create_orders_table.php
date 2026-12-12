<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reservation_id')
                ->nullable()
                ->constrained('reservations')
                ->restrictOnDelete();

            $table->string('guest_name', 255)->nullable();
            $table->string('guest_email')->nullable();
            $table->string('guest_phone', 30)->nullable();

            $table->string('checkout_token_hash', 64)
                ->nullable()
                ->unique();

            $table->string('number', 30)->unique();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('fees', 10, 2)->default(0);
            $table->decimal('fee_tax', 10, 2)->default(0);
            $table->decimal('donation', 10, 2)->default(0);

            $table->decimal('platform_commission', 10, 2)
                ->default(0);

            $table->decimal('total', 10, 2)->default(0);

            $table->timestamps();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->unique(
                'reservation_id',
                'orders_reservation_id_unique',
            );

            $table->index(
                ['entity_id', 'status'],
                'orders_entity_id_status_index',
            );

            $table->index(
                ['user_id', 'status'],
                'orders_user_id_status_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};