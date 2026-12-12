<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_refund_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->foreignId('ticket_id')
                ->constrained('tickets')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('refund_id')
                ->nullable()
                ->constrained('refunds')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status', 20)
                ->default('pending')
                ->index();

            $table->decimal('refund_percentage', 5, 2)
                ->default(100);

            $table->decimal('requested_amount', 10, 2)
                ->default(0);

            $table->decimal('approved_amount', 10, 2)
                ->nullable();

            $table->text('reason')->nullable();

            $table->text('review_note')->nullable();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(
                ['entity_id', 'status'],
                'ticket_refund_requests_entity_status_index',
            );

            $table->index(
                ['ticket_id', 'status'],
                'ticket_refund_requests_ticket_status_index',
            );

            $table->index(
                ['user_id', 'status'],
                'ticket_refund_requests_user_status_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_refund_requests');
    }
};