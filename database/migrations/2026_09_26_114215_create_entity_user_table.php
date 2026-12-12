<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entity_user', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('status', 20)
                ->default('active');

            $table->timestamps();

            $table->unique(
                ['entity_id', 'user_id'],
                'entity_user_entity_id_user_id_unique'
            );

            $table->index(
                ['entity_id', 'status'],
                'entity_user_entity_id_status_index'
            );

            $table->index(
                ['user_id', 'status'],
                'entity_user_user_id_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_user');
    }
};