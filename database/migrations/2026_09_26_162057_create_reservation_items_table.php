<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('reservation_id')
                ->constrained('reservations')
                ->cascadeOnDelete();

            $table->foreignId('session_ticket_type_id')
                ->constrained('session_ticket_types')
                ->restrictOnDelete();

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
                ['reservation_id', 'session_ticket_type_id'],
                'reservation_items_reservation_ticket_type_index',
            );

            $table->index(
                ['session_ticket_type_id'],
                'reservation_items_ticket_type_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_items');
    }
};