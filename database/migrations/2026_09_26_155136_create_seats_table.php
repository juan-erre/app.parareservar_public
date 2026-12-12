<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('venue_section_id')
                ->constrained('venue_sections')
                ->cascadeOnDelete();

            $table->string('row', 30)->nullable();
            $table->string('number', 30);
            $table->string('label', 100)->nullable();

            $table->decimal('position_x', 10, 4)->nullable();
            $table->decimal('position_y', 10, 4)->nullable();

            $table->string('status', 20)
                ->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['venue_section_id', 'row', 'number'],
                'seats_section_row_number_unique'
            );

            $table->index(
                ['venue_section_id', 'status'],
                'seats_venue_section_id_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};