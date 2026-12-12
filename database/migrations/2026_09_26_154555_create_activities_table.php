<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->string('name_es', 200);
            $table->string('name_en', 200);
            $table->string('slug', 220);

            $table->string('short_description_es', 500)
                ->nullable();

            $table->string('short_description_en', 500)
                ->nullable();

            $table->text('description_es')
                ->nullable();

            $table->text('description_en')
                ->nullable();

            $table->string('image')
                ->nullable();

            $table->string('publication_url', 500)
                ->nullable();

            $table->string('performer', 255)
                ->nullable();

            $table->string('booking_type', 20)
                ->default('session');

            $table->string('status', 20)
                ->default('draft');

            $table->string('visibility', 20)
                ->default('public');

            $table->timestamp('starts_at')
                ->nullable();

            $table->timestamp('ends_at')
                ->nullable();

            $table->timestamp('published_at')
                ->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['entity_id', 'slug'],
                'activities_entity_id_slug_unique'
            );

            $table->index(
                ['entity_id', 'status'],
                'activities_entity_id_status_index'
            );

            $table->index(
                ['entity_id', 'starts_at'],
                'activities_entity_id_starts_at_index'
            );

            $table->index(
                ['entity_id', 'published_at'],
                'activities_entity_id_published_at_index'
            );

            $table->index(
                ['entity_id', 'visibility', 'status', 'published_at'],
                'activities_public_listing_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};