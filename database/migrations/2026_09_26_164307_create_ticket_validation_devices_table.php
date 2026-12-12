<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_validation_devices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->string('name', 150);

            $table->string('identifier', 255)
                ->nullable();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 20)
                ->default('active');

            $table->timestamp('last_used_at')
                ->nullable();

            $table->json('metadata')
                ->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['entity_id', 'status'],
                'ticket_validation_devices_entity_status_index'
            );

            $table->index(
                ['user_id', 'status'],
                'ticket_validation_devices_user_status_index'
            );

            $table->unique(
                ['entity_id', 'identifier'],
                'ticket_validation_devices_entity_identifier_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_validation_devices');
    }
};