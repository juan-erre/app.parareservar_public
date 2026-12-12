<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_validations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ticket_id')
                ->constrained('tickets')
                ->restrictOnDelete();

            $table->foreignId('validation_device_id')
                ->nullable()
                ->constrained('ticket_validation_devices')
                ->nullOnDelete();

            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('validated_at');

            $table->string('result', 30);

            $table->json('device_info')
                ->nullable();

            $table->string('ip_address', 45)
                ->nullable();

            $table->json('metadata')
                ->nullable();

            $table->timestamp('created_at');

            $table->index(
                ['ticket_id', 'validated_at'],
                'ticket_validations_ticket_id_validated_at_index'
            );

            $table->index(
                ['validation_device_id', 'validated_at'],
                'ticket_validations_device_validated_at_index'
            );

            $table->index(
                ['validated_by', 'validated_at'],
                'ticket_validations_user_validated_at_index'
            );

            $table->index(
                ['result', 'validated_at'],
                'ticket_validations_result_validated_at_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_validations');
    }
};