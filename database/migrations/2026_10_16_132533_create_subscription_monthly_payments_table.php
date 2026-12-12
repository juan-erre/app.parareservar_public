<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_monthly_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_id')
                ->constrained('subscriptions')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('year');

            $table->unsignedTinyInteger('month');

            $table->timestamp('recorded_at');

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();
            
            $table->boolean('annual_payment')->default(false);
            
            $table->timestamps();

            $table->unique(
                ['subscription_id', 'year', 'month'],
                'subscription_monthly_payments_period_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_monthly_payments');
    }
};
