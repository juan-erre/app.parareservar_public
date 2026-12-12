<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_item_fees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('reservation_item_id')
                ->constrained('reservation_items')
                ->cascadeOnDelete();

            $table->foreignId('fee_type_id')
                ->constrained('fee_types')
                ->restrictOnDelete();

            $table->string('description', 255);

            $table->string('calculation_type', 20);

            $table->decimal('quantity', 10, 2)
                ->default(1);

            $table->decimal('rate', 10, 2)
                ->default(0);

            $table->decimal('amount', 10, 2)
                ->default(0);

            $table->decimal('tax_rate', 5, 2)
                ->default(0);

            $table->decimal('tax', 10, 2)
                ->default(0);

            $table->timestamps();

            $table->index(
                ['reservation_item_id'],
                'reservation_item_fees_item_index'
            );

            $table->index(
                ['fee_type_id'],
                'reservation_item_fees_fee_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_item_fees');
    }
};
