<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->string('name_es', 150);
            $table->string('name_en', 150);

            $table->text('description_es')->nullable();
            $table->text('description_en')->nullable();

            $table->string('status', 20)
                ->default('active');

            $table->unsignedInteger('sort_order')
                ->default(0);

            $table->boolean('is_nominative')
                ->default(false);

            $table->boolean('is_transferable')
                ->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['entity_id', 'status'],
                'ticket_types_entity_id_status_index'
            );

            $table->index(
                ['entity_id', 'sort_order'],
                'ticket_types_entity_id_sort_order_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_types');
    }
};
