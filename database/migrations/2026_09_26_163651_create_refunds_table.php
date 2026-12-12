<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();

            $table->foreignId('payment_id')
                ->constrained('payments')
                ->restrictOnDelete();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->string('provider_refund_id', 255)
                ->nullable();

            $table->decimal('amount', 10, 2);

            $table->string('reason', 255)
                ->nullable();

            $table->string('status', 20)
                ->default('pending')
                ->index();

            $table->json('metadata')
                ->nullable();

            $table->timestamps();

            $table->timestamp('completed_at')
                ->nullable();

            $table->unique(
                ['payment_id', 'provider_refund_id'],
                'refunds_payment_id_provider_refund_id_unique'
            );

            $table->index(
                ['order_id', 'status'],
                'refunds_order_id_status_index'
            );

            $table->index(
                ['payment_id', 'status'],
                'refunds_payment_id_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
