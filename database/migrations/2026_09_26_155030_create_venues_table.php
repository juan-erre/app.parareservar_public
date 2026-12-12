<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->string('name_es', 200);
            $table->string('name_en', 200);
            $table->string('slug', 220);

            $table->text('description_es')->nullable();
            $table->text('description_en')->nullable();

            $table->string('address', 255)->nullable();
            $table->string('address_2', 255)->nullable();
            $table->string('city', 150)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('province', 150)->nullable();
            $table->string('country', 2)->default('ES');

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->unsignedInteger('capacity')->nullable();

            $table->string('status', 20)
                ->default('active')
                ->index();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['entity_id', 'slug'],
                'venues_entity_id_slug_unique'
            );

            $table->index(
                ['entity_id', 'status'],
                'venues_entity_id_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venues');
    }
};