<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->restrictOnDelete();

            $table->string('name_es', 150);
            $table->string('name_en', 150);
            $table->string('code', 50);

            $table->string('type', 30);

            $table->string('calculation_type', 20);

            $table->decimal('value', 10, 2)
                ->default(0);

            $table->decimal('tax_rate', 5, 2)
                ->default(0);

            $table->string('application', 20);

            $table->boolean('is_optional')
                ->default(false);

            $table->string('status', 20)
                ->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['entity_id', 'code'],
                'fee_types_entity_id_code_unique'
            );

            $table->index(
                ['entity_id', 'type', 'status'],
                'fee_types_entity_type_status_index'
            );

            $table->index(
                ['entity_id', 'application', 'status'],
                'fee_types_entity_application_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_types');
    }
};