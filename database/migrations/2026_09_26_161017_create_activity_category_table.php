<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_category', function (Blueprint $table) {
            $table->foreignId('activity_id')
                ->constrained('activities')
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained('activity_categories')
                ->cascadeOnDelete();

            $table->primary(
                ['activity_id', 'category_id'],
                'activity_category_primary'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_category');
    }
};
