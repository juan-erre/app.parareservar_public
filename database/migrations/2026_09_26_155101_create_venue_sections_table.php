<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_sections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('venue_id')
                ->constrained('venues')
                ->cascadeOnDelete();

            $table->string('name', 150);
            $table->string('code', 50);

            $table->text('description')->nullable();

            $table->unsignedInteger('capacity')->nullable();

            $table->unsignedInteger('sort_order')
                ->default(0);

            $table->string('status', 20)
                ->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['venue_id', 'code'],
                'venue_sections_venue_id_code_unique'
            );

            $table->index(
                ['venue_id', 'status'],
                'venue_sections_venue_id_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_sections');
    }
};