<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();

            $table->string('status', 20)
                ->default('active')
                ->index();

            $table->string('provider', 50)->nullable();

            $table->string('provider_subscription_id', 255)
                ->nullable();

            $table->string('billing_period', 20)
                ->default('monthly');

            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->date('annual_payment_started_at')->nullable();
            $table->date('annual_payment_until')->nullable();

            $table->timestamps();

            $table->index(
                ['entity_id', 'status'],
                'subscriptions_entity_id_status_index',
            );

            $table->index(
                ['plan_id', 'status'],
                'subscriptions_plan_id_status_index',
            );

            $table->unique(
                ['provider', 'provider_subscription_id'],
                'subscriptions_provider_provider_subscription_id_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};