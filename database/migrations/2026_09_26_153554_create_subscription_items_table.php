<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_id')
                ->constrained('subscriptions')
                ->cascadeOnDelete();

            $table->string('code', 50);

            $table->unsignedInteger('quantity')
                ->default(1);

            $table->decimal('unit_price', 10, 2)
                ->default(0);

            $table->timestamps();

            $table->unique(
                ['subscription_id', 'code'],
                'subscription_items_subscription_id_code_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_items');
    }
};