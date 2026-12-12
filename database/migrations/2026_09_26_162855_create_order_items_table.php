<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            $table->foreignId('reservation_item_id')
                ->nullable()
                ->constrained('reservation_items')
                ->restrictOnDelete();

            $table->foreignId('session_ticket_type_id')
                ->nullable()
                ->constrained('session_ticket_types')
                ->restrictOnDelete();

            $table->string('description', 255);

            $table->unsignedInteger('quantity');

            $table->decimal('unit_price', 10, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('fees', 10, 2)->default(0);
            $table->decimal('fee_tax', 10, 2)->default(0);
            $table->decimal('donation', 10, 2)->default(0);

            $table->decimal('platform_commission', 10, 2)
                ->default(0);

            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);

            $table->timestamps();

            $table->index(
                ['order_id'],
                'order_items_order_id_index',
            );

            $table->index(
                ['session_ticket_type_id'],
                'order_items_session_ticket_type_id_index',
            );

            $table->unique(
                'reservation_item_id',
                'order_items_reservation_item_id_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};