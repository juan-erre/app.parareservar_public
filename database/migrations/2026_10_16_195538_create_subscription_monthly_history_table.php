<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_monthly_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');

            // paid, unpaid o no_subscription
            $table->string('status', 30);

            // Datos históricos de la suscripción y el plan.
            // Se conservan aunque posteriormente cambien.
            $table->unsignedBigInteger('subscription_id')->nullable();
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('plan_name')->nullable();
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_yearly', 10, 2)->default(0);
            $table->string('billing_period', 20)->nullable();

            // Datos del pago, si existió.
            $table->timestamp('recorded_at')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->boolean('annual_payment')->default(false);

            $table->timestamp('archived_at');
            $table->timestamps();

            $table->unique(
                ['entity_id', 'year', 'month'],
                'subscription_monthly_history_period_unique',
            );

            $table->index(['year', 'month', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_monthly_history');
    }
};
