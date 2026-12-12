<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();

            $table->string('provider', 50);

            $table->string('event_id', 255);

            $table->string('event_type', 100);

            $table->json('payload');

            $table->string('status', 20)
                ->default('pending');

            $table->timestamp('processed_at')
                ->nullable();

            $table->timestamps();

            $table->unique(
                ['provider', 'event_id'],
                'payment_webhook_events_provider_event_id_unique'
            );

            $table->index(
                ['provider', 'status'],
                'payment_webhook_events_provider_status_index'
            );

            $table->index(
                ['event_type', 'status'],
                'payment_webhook_events_type_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
    }
};
