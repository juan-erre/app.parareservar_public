<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_categories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->nullable()
                ->constrained('entities')
                ->nullOnDelete();

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('activity_categories')
                ->nullOnDelete();

            $table->string('name_es', 150);
            $table->string('name_en', 150);
            $table->string('slug', 180);

            $table->text('description_es')->nullable();
            $table->text('description_en')->nullable();

            $table->string('status', 20)
                ->default('active');

            $table->unsignedInteger('sort_order')
                ->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['entity_id', 'status'],
                'activity_categories_entity_id_status_index'
            );

            $table->index(
                ['parent_id', 'sort_order'],
                'activity_categories_parent_id_sort_order_index'
            );

            $table->index(
                ['entity_id', 'slug'],
                'activity_categories_entity_id_slug_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_categories');
    }
};