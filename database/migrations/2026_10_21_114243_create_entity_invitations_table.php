<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entity_invitations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->constrained('entities')
                ->cascadeOnDelete();

            $table->foreignId('invited_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('email', 255);
            $table->string('role', 20);

            // SHA-256 del token; nunca almacenar el token en claro.
            $table->char('token_hash', 64)->unique();

            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();

            $table->index(
                ['entity_id', 'email', 'accepted_at', 'revoked_at'],
                'entity_invitations_entity_email_state_index',
            );

            $table->index(
                ['expires_at', 'accepted_at', 'revoked_at'],
                'entity_invitations_expiration_state_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_invitations');
    }
};