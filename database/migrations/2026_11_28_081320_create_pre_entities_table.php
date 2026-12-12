<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pre_entities', function (Blueprint $table): void {
            $table->id();

            // Usuario que presenta la solicitud.
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Datos de la entidad solicitada.
            $table->string('name', 150);
            $table->string('legal_name', 200)->nullable();
            $table->string('tax_id', 50)->nullable();

            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website')->nullable();

            $table->string('logo')->nullable();

            $table->string('contact_person', 150)->nullable();
            $table->text('notes')->nullable();

            $table->string('timezone', 50)
                ->default('Europe/Madrid');

            // Estado y revisión administrativa.
            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->text('rejection_reason')->nullable();

            // Entidad real generada tras la aprobación.
            $table->foreignId('entity_id')
                ->nullable()
                ->unique()
                ->constrained('entities')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(
                ['user_id', 'status'],
                'pre_entities_user_status_index',
            );

            $table->index(
                ['status', 'created_at'],
                'pre_entities_status_created_at_index',
            );

            $table->index(
                'tax_id',
                'pre_entities_tax_id_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pre_entities');
    }
};
