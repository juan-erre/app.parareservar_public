<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->string('provider', 50);

            $table->string('provider_payment_id', 255)
                ->nullable();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->decimal('amount', 10, 2)
                ->default(0);

            $table->string('payment_method', 50)
                ->nullable();

            $table->json('metadata')
                ->nullable();

            $table->timestamp('paid_at')
                ->nullable();

            $table->timestamp('failed_at')
                ->nullable();

            $table->timestamp('cancelled_at')
                ->nullable();

            $table->timestamps();

            $table->unique(
                ['provider', 'provider_payment_id'],
                'payments_provider_payment_id_unique'
            );

            $table->index(
                ['order_id', 'status'],
                'payments_order_id_status_index'
            );

            $table->index(
                ['provider', 'status'],
                'payments_provider_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
