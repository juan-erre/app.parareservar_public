<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_ticket_types', function (Blueprint $table) {
            $table->id();

            $table->foreignId('activity_session_id')
                ->constrained('activity_sessions')
                ->cascadeOnDelete();

            $table->foreignId('ticket_type_id')
                ->constrained('ticket_types')
                ->restrictOnDelete();

            $table->decimal('price', 10, 2)
                ->default(0);

            $table->decimal('tax_rate', 5, 2)
                ->default(0);

            $table->unsignedInteger('capacity')
                ->nullable();

            $table->unsignedInteger('min_quantity')
                ->default(1);

            $table->unsignedInteger('max_quantity')
                ->nullable();

            $table->timestamp('sales_start_at')->nullable();
            $table->timestamp('sales_end_at')->nullable();

            $table->string('status', 20)
                ->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['activity_session_id', 'ticket_type_id'],
                'session_ticket_types_session_id_ticket_type_id_unique'
            );

            $table->index(
                ['ticket_type_id', 'status'],
                'session_ticket_types_ticket_type_id_status_index'
            );

            $table->index(
                ['sales_start_at', 'sales_end_at'],
                'session_ticket_types_sales_window_index'
            );

            $table->index(
                [
                    'activity_session_id',
                    'status',
                    'sales_start_at',
                    'sales_end_at',
                ],
                'session_ticket_types_sales_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_ticket_types');
    }
};