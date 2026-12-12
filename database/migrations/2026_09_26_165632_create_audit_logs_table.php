<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('entity_id')
                ->nullable()
                ->constrained('entities')
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('user_type', 150)->nullable();

            $table->string('event', 50);

            $table->string('auditable_type', 150);

            $table->unsignedBigInteger('auditable_id')
                ->nullable();

            $table->string('description', 500)
                ->nullable();

            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->text('url')->nullable();
            $table->string('tags')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('request_id', 100)->nullable();

            $table->json('metadata')->nullable();

            $table->timestamp('created_at');
            $table->timestamp('updated_at')->nullable();

            $table->index(
                ['entity_id', 'created_at'],
                'audit_logs_entity_created_at_index',
            );

            $table->index(
                ['user_id', 'created_at'],
                'audit_logs_user_created_at_index',
            );

            $table->index(
                ['user_type', 'user_id'],
                'audit_logs_user_morph_index',
            );

            $table->index(
                ['auditable_type', 'auditable_id'],
                'audit_logs_auditable_index',
            );

            $table->index(
                ['event', 'created_at'],
                'audit_logs_action_created_at_index',
            );

            $table->index(
                ['request_id'],
                'audit_logs_request_id_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};