<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('activity_id')
                ->constrained('activities')
                ->restrictOnDelete();

            $table->foreignId('venue_id')
                ->nullable()
                ->constrained('venues')
                ->restrictOnDelete();

            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();

            $table->unsignedInteger('capacity')->nullable();

            $table->string('status', 20)
                ->default('scheduled');

            $table->timestamp('sales_start_at')->nullable();
            $table->timestamp('sales_end_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['activity_id', 'starts_at'],
                'activity_sessions_activity_id_starts_at_index'
            );

            $table->index(
                ['venue_id', 'starts_at'],
                'activity_sessions_venue_id_starts_at_index'
            );

            $table->index(
                ['activity_id', 'status'],
                'activity_sessions_activity_id_status_index'
            );

            $table->index(
                ['sales_start_at', 'sales_end_at'],
                'activity_sessions_sales_window_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_sessions');
    }
};