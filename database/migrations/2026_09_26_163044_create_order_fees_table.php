<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_fees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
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
                ['order_id'],
                'order_fees_order_id_index'
            );

            $table->index(
                ['fee_type_id'],
                'order_fees_fee_type_id_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_fees');
    }
};