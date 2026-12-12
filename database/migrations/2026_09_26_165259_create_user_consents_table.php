<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_consents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('entity_id')
                ->nullable()
                ->constrained('entities')
                ->nullOnDelete();

            $table->foreignId('activity_id')
                ->nullable()
                ->constrained('activities')
                ->nullOnDelete();

            $table->foreignId('legal_document_id')
                ->constrained('legal_documents')
                ->restrictOnDelete();

            $table->string('consent_type', 50);

            $table->string('status', 20);

            $table->string('document_version', 50);

            $table->string('document_url', 500)
                ->nullable();

            $table->timestamp('granted_at')
                ->nullable();

            $table->timestamp('revoked_at')
                ->nullable();

            $table->string('ip_address', 45)
                ->nullable();

            $table->string('user_agent', 500)
                ->nullable();

            $table->json('metadata')
                ->nullable();

            $table->timestamps();

            $table->index(
                ['user_id', 'consent_type'],
                'user_consents_user_type_index'
            );

            $table->index(
                ['entity_id', 'consent_type'],
                'user_consents_entity_type_index'
            );

            $table->index(
                ['activity_id', 'consent_type'],
                'user_consents_activity_type_index'
            );

            $table->index(
                ['legal_document_id'],
                'user_consents_legal_document_index'
            );

            $table->index(
                ['status', 'granted_at'],
                'user_consents_status_granted_at_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_consents');
    }
};