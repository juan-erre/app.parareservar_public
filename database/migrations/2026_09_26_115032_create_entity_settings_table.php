<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entity_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->cascadeOnDelete();

            $table->string('section', 50)
                ->default('general');

            $table->string('key', 100);

            $table->text('value')->nullable();

            $table->string('type', 20)
                ->default('string');

            $table->timestamps();

            $table->unique(
                ['entity_id', 'key'],
                'entity_settings_entity_id_key_unique'
            );

            $table->index(
                ['entity_id', 'section'],
                'entity_settings_entity_id_section_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_settings');
    }
};